<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\PaymentNotificationModel;
use App\Models\UserModel;
use App\Services\MidtransService;
use App\Services\StockLockService;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Filters;
use Config\Services;

final class FakeCheckoutMidtransService extends MidtransService
{
    /** @var array<string, array<string, mixed>|\Throwable> */
    public array $statusMap = [];

    public int $createSnapCalls = 0;
    public int $getStatusCalls  = 0;

    public function __construct(
        string $serverKey = 'SB-Mid-server-TEST-SECRET',
        string $clientKey = 'SB-Mid-client-TEST-PUBLIC',
        bool $isProduction = false
    ) {
        parent::__construct($serverKey, $clientKey, $isProduction);
    }

    public function createSnapTransaction(array $order, array $orderItems, array $user): array
    {
        $this->createSnapCalls++;

        return [
            'token'        => 'snap-tok-' . $this->createSnapCalls . '-' . ($order['order_number'] ?? 'ord'),
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/fake',
        ];
    }

    public function getStatus(string $orderNumber): array
    {
        $this->getStatusCalls++;

        if (! array_key_exists($orderNumber, $this->statusMap)) {
            throw new \RuntimeException('404 Transaction does not exist');
        }

        $entry = $this->statusMap[$orderNumber];
        if ($entry instanceof \Throwable) {
            throw $entry;
        }

        return $entry;
    }
}

final class PaymentCheckoutWebhookFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private const FAKE_SERVER_KEY = 'SB-Mid-server-TEST-SECRET';
    private const FAKE_CLIENT_KEY = 'SB-Mid-client-TEST-PUBLIC';

    private FakeCheckoutMidtransService $fakeMidtrans;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeMidtrans = new FakeCheckoutMidtransService(self::FAKE_SERVER_KEY, self::FAKE_CLIENT_KEY, false);
        Services::injectMock('midtrans', $this->fakeMidtrans);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('midtrans');
        parent::tearDown();
    }

    private function createBuyer(string $suffix): array
    {
        $id = (int) model(UserModel::class)->insert([
            'google_id' => 'g-phaseb-' . $suffix,
            'name'      => 'Buyer ' . $suffix,
            'email'     => 'buyer-' . $suffix . '@example.com',
            'role'      => UserModel::ROLE_BUYER,
        ], true);

        return model(UserModel::class)->find($id);
    }

    private function createLockedOrder(int $buyerId, array $itemIds): array
    {
        $lock = new StockLockService(null, $this->fakeMidtrans);
        $res  = $lock->startCheckout($buyerId, $itemIds);
        $this->assertTrue($res['ok'], $res['message'] ?? 'startCheckout failed');

        return model(OrderModel::class)->where('order_number', $res['order_number'])->first();
    }

    private function validShippingPayload(): array
    {
        return [
            'recipient_name'  => 'Astri Nurtiyas',
            'recipient_phone' => '081234567890',
            'address'         => 'Jl. Senopati No. 42B, Kebayoran Baru',
            'province'        => 'DKI Jakarta',
            'city'            => 'Jakarta Selatan',
            'postal_code'     => '12190',
        ];
    }

    private function signedWebhookPayload(array $order, string $txStatus, array $overrides = []): array
    {
        $orderId     = (string) ($overrides['order_id'] ?? $order['order_number']);
        $statusCode  = (string) ($overrides['status_code'] ?? '200');
        $grossAmount = (string) ($overrides['gross_amount'] ?? number_format((int) $order['total'], 2, '.', ''));

        $payload = array_merge([
            'order_id'           => $orderId,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmount,
            'transaction_status' => $txStatus,
            'transaction_id'     => 'tx-' . uniqid('', true),
            'payment_type'       => 'qris',
        ], $overrides);

        $payload['signature_key'] = hash(
            'sha512',
            (string) $payload['order_id'] . (string) $payload['status_code'] . (string) $payload['gross_amount'] . self::FAKE_SERVER_KEY
        );

        return $payload;
    }

    public function testCsrfExemptionAppliesOnlyToMidtransWebhook(): void
    {
        $filters = new Filters();
        $before  = $filters->globals['before'];

        $this->assertArrayHasKey('csrf', $before);
        $this->assertSame(['payment/midtrans/notification'], $before['csrf']['except']);

        // 1. Webhook accepts POST without any CSRF token (reaches controller, not CSRF filter)
        $webhookRes = $this->withBodyFormat('json')
            ->post('/payment/midtrans/notification', ['order_id' => 'PKT-ORD-NONE', 'signature_key' => 'bad']);
        // Invalid signature returns 403 from controller with JSON message 'Invalid signature.'
        $webhookRes->assertStatus(403);
        $webhookJson = json_decode($webhookRes->getJSON(), true);
        $this->assertSame('Invalid signature.', $webhookJson['message'] ?? null);

        // 2. Other POST routes MUST still enforce CSRF when token is omitted
        $csrfBlocked = false;
        try {
            $res = $this->withBodyFormat('json')->post('/cart/add', ['item_id' => 1]);
            if ($res->response()->getStatusCode() === 403) {
                $csrfBlocked = true;
            }
        } catch (SecurityException $e) {
            $csrfBlocked = true;
        }
        $this->assertTrue($csrfBlocked, 'POST /cart/add must still be protected by the global CSRF filter.');
    }

    public function testWebhookInvalidSignatureReturns403LogsAuditAndChangesNothing(): void
    {
        $buyer = $this->createBuyer('sigfail');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order = $this->createLockedOrder((int) $buyer['id'], [(int) $item['id']]);

        $tampered = $this->signedWebhookPayload($order, 'settlement');
        $tampered['signature_key'] = str_repeat('a', 128);

        $res = $this->withBodyFormat('json')->post('/payment/midtrans/notification', $tampered);
        $res->assertStatus(403);

        // Order and item MUST be completely untouched
        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $freshOrder['status']);
        $this->assertNull($freshOrder['paid_at']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $freshItem['status']);

        // Audit row recorded with signature_valid = 0
        $logs = model(PaymentNotificationModel::class)->getByOrderNumber($order['order_number']);
        $this->assertCount(1, $logs);
        $this->assertSame(0, (int) $logs[0]['signature_valid']);
        $this->assertSame((int) $order['id'], (int) $logs[0]['order_id']);
    }

    public function testWebhookQrisSettlementAndDuplicateReturn200WithoutAdminAction(): void
    {
        $buyer = $this->createBuyer('qris-settle');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order = $this->createLockedOrder((int) $buyer['id'], [(int) $item['id']]);

        $payload = $this->signedWebhookPayload($order, 'settlement', [
            'payment_type'   => 'qris',
            'transaction_id' => 'tx-qris-777',
        ]);

        // First webhook delivery -> 200, settles order & marks item sold
        $res1 = $this->withBodyFormat('json')->post('/payment/midtrans/notification', $payload);
        $res1->assertStatus(200);
        $json1 = json_decode($res1->getJSON(), true);
        $this->assertTrue($json1['ok'] ?? false);
        $this->assertSame('settled', $json1['action'] ?? null);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $freshOrder['status']);
        $this->assertSame('qris', $freshOrder['payment_type']);
        $this->assertSame(ItemModel::STATUS_SOLD, $freshItem['status']);

        // Duplicate webhook delivery -> also returns 200 idempotently
        $res2 = $this->withBodyFormat('json')->post('/payment/midtrans/notification', $payload);
        $res2->assertStatus(200);
        $json2 = json_decode($res2->getJSON(), true);
        $this->assertTrue($json2['ok'] ?? false);
        $this->assertSame('noop', $json2['action'] ?? null);
    }

    public function testWebhookVirtualAccountPendingThenSettlement(): void
    {
        $buyer = $this->createBuyer('va-flow');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order = $this->createLockedOrder((int) $buyer['id'], [(int) $item['id']]);

        // Step 1: VA pending
        $pendingPayload = $this->signedWebhookPayload($order, 'pending', [
            'status_code'  => '201',
            'payment_type' => 'bank_transfer',
        ]);
        $resPending = $this->withBodyFormat('json')->post('/payment/midtrans/notification', $pendingPayload);
        $resPending->assertStatus(200);

        $midOrder = model(OrderModel::class)->find((int) $order['id']);
        $midItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $midOrder['status']);
        $this->assertSame('pending', $midOrder['transaction_status']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $midItem['status']);

        // Step 2: VA settlement
        $settlePayload = $this->signedWebhookPayload($order, 'settlement', [
            'status_code'  => '200',
            'payment_type' => 'bank_transfer',
        ]);
        $resSettle = $this->withBodyFormat('json')->post('/payment/midtrans/notification', $settlePayload);
        $resSettle->assertStatus(200);

        $finalOrder = model(OrderModel::class)->find((int) $order['id']);
        $finalItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $finalOrder['status']);
        $this->assertSame('bank_transfer', $finalOrder['payment_type']);
        $this->assertSame(ItemModel::STATUS_SOLD, $finalItem['status']);
    }

    public function testCheckoutPayValidatesSavesShippingCreatesAndReusesSnapToken(): void
    {
        $buyer = $this->createBuyer('pay-reuse');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order = $this->createLockedOrder((int) $buyer['id'], [(int) $item['id']]);

        $session = ['user' => ['id' => (int) $buyer['id'], 'name' => $buyer['name'], 'email' => $buyer['email'], 'role' => 'buyer']];

        // 1. Invalid shipping input -> 422 JSON with validation errors
        $badPayload                = $this->validShippingPayload();
        $badPayload['postal_code'] = '123'; // must be 5 digits
        $badRes                    = $this->withSession($session)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('/checkout/' . $order['order_number'] . '/pay', $badPayload);
        $badRes->assertStatus(422);
        $badJson = json_decode($badRes->getJSON(), true);
        $this->assertFalse($badJson['ok'] ?? true);
        $this->assertNotEmpty($badJson['csrf'] ?? '');

        // 2. Valid shipping input -> 200 JSON with snap_token; order stays awaiting_payment
        $res1 = $this->withSession($session)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('/checkout/' . $order['order_number'] . '/pay', $this->validShippingPayload());
        $res1->assertStatus(200);
        $json1 = json_decode($res1->getJSON(), true);

        $this->assertTrue($json1['ok'] ?? false);
        $this->assertNotEmpty($json1['snap_token'] ?? '');
        $this->assertNotEmpty($json1['csrf'] ?? '');
        $this->assertSame(1, $this->fakeMidtrans->createSnapCalls);

        $savedOrder = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $savedOrder['status']);
        $this->assertNull($savedOrder['paid_at']);
        $this->assertSame('Astri Nurtiyas', $savedOrder['recipient_name']);
        $this->assertSame('12190', $savedOrder['postal_code']);
        $this->assertSame($order['order_number'], $savedOrder['midtrans_order_id']);
        $this->assertSame($json1['snap_token'], $savedOrder['snap_token']);

        // 3. Reopening Snap popup (calling /pay again while lock is valid) reuses the SAME snap_token
        $res2 = $this->withSession($session)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('/checkout/' . $order['order_number'] . '/pay', $this->validShippingPayload());
        $res2->assertStatus(200);
        $json2 = json_decode($res2->getJSON(), true);

        $this->assertTrue($json2['ok'] ?? false);
        $this->assertSame($json1['snap_token'], $json2['snap_token']);
        $this->assertSame(1, $this->fakeMidtrans->createSnapCalls, 'Snap token must be reused without calling createSnapTransaction again.');
    }

    public function testCheckoutStatusPollsGatewayAndWorksWithoutWebhookAndBlocksNonOwner(): void
    {
        $owner    = $this->createBuyer('status-owner');
        $stranger = $this->createBuyer('status-other');
        $item     = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order    = $this->createLockedOrder((int) $owner['id'], [(int) $item['id']]);

        // Mark midtrans_order_id as if Snap was initiated
        \Config\Database::connect()->table('orders')->where('id', (int) $order['id'])->update([
            'midtrans_order_id' => $order['order_number'],
            'snap_token'        => 'snap-tok-poll',
        ]);

        // Non-owner gets 404
        $strangerRes = $this->withSession([
            'user' => ['id' => (int) $stranger['id'], 'name' => $stranger['name'], 'email' => $stranger['email'], 'role' => 'buyer'],
        ])->get('/checkout/' . $order['order_number'] . '/status');
        $strangerRes->assertStatus(404);

        // Mock Midtrans Get Status returning settlement (simulating localhost without webhook)
        $this->fakeMidtrans->statusMap[$order['order_number']] = $this->signedWebhookPayload($order, 'settlement', [
            'payment_type' => 'gopay',
        ]);

        $ownerRes = $this->withSession([
            'user' => ['id' => (int) $owner['id'], 'name' => $owner['name'], 'email' => $owner['email'], 'role' => 'buyer'],
        ])->get('/checkout/' . $order['order_number'] . '/status');
        $ownerRes->assertStatus(200);

        $json = json_decode($ownerRes->getJSON(), true);
        $this->assertTrue($json['ok'] ?? false);
        $this->assertTrue($json['paid'] ?? false);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $json['status'] ?? null);
        $this->assertSame('gopay', $json['payment_type'] ?? null);

        $freshItem = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(ItemModel::STATUS_SOLD, $freshItem['status']);
    }

    public function testCheckoutViewRendersSnapAndNeverExposesServerKeyAndSubmitRouteIsRemoved(): void
    {
        $buyer = $this->createBuyer('view-snap');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order = $this->createLockedOrder((int) $buyer['id'], [(int) $item['id']]);

        $session = ['user' => ['id' => (int) $buyer['id'], 'name' => $buyer['name'], 'email' => $buyer['email'], 'role' => 'buyer']];

        // Checkout page renders Snap script, client key, Bayar Sekarang, NO proof upload, NO server key
        $showRes = $this->withSession($session)->get('/checkout/' . $order['order_number']);
        $showRes->assertStatus(200);
        $html = $showRes->getBody();

        $this->assertStringContainsString('Bayar Sekarang', $html);
        $this->assertStringContainsString('https://app.sandbox.midtrans.com/snap/snap.js', $html);
        $this->assertStringContainsString('data-client-key="' . self::FAKE_CLIENT_KEY . '"', $html);
        $this->assertStringNotContainsString(self::FAKE_SERVER_KEY, $html);
        $this->assertStringNotContainsString('payment_proof', $html);
        $this->assertStringNotContainsString('tab-bca', $html);

        // Old POST /checkout/{no}/submit route is removed -> 404
        $submitRes = $this->withSession($session)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/checkout/' . $order['order_number'] . '/submit', $this->validShippingPayload());
        $submitRes->assertStatus(404);

        // Legacy GET /orders/{no}/proof route still resolves (returns 404 for no proof file, not route missing; returns 200 when file exists)
        $proofDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'proofs';
        if (! is_dir($proofDir)) {
            mkdir($proofDir, 0755, true);
        }
        $tmpProof = 'legacy_test_' . uniqid() . '.jpg';
        file_put_contents($proofDir . DIRECTORY_SEPARATOR . $tmpProof, "\xFF\xD8\xFF\xE0legacy");
        \Config\Database::connect()->table('orders')->where('id', (int) $order['id'])->update([
            'payment_proof_path' => 'proofs/' . $tmpProof,
        ]);

        try {
            $proofRes = $this->withSession($session)->get('/orders/' . $order['order_number'] . '/proof');
            $proofRes->assertStatus(200);
        } finally {
            @unlink($proofDir . DIRECTORY_SEPARATOR . $tmpProof);
        }
    }

    public function testTimerExpiryReleasesItemsAndTwoBuyersRaceAllowsOnlyOnePaymentPage(): void
    {
        $db     = \Config\Database::connect();
        $buyer1 = $this->createBuyer('race-1');
        $buyer2 = $this->createBuyer('race-2');
        $item   = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $itemId = (int) $item['id'];

        $session1 = ['user' => ['id' => (int) $buyer1['id'], 'name' => $buyer1['name'], 'email' => $buyer1['email'], 'role' => 'buyer']];
        $session2 = ['user' => ['id' => (int) $buyer2['id'], 'name' => $buyer2['name'], 'email' => $buyer2['email'], 'role' => 'buyer']];

        // Buyer 1 starts checkout and gets the 1-of-1 payment page
        $start1 = $this->withSession($session1)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/checkout/start', ['item_id' => $itemId]);
        $start1->assertRedirect();
        $redirect1 = $start1->getRedirectUrl();
        $this->assertStringContainsString('/checkout/PKT-ORD-', $redirect1);

        $order1 = model(OrderModel::class)->where('user_id', (int) $buyer1['id'])->orderBy('id', 'DESC')->first();
        $this->assertNotNull($order1);

        // Buyer 2 races for the same item -> blocked and redirected back to /cart
        $start2 = $this->withSession($session2)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/checkout/start', ['item_id' => $itemId]);
        $start2->assertRedirect();
        $this->assertStringContainsString('/cart', $start2->getRedirectUrl());

        // Buyer 2 also cannot open Buyer 1's checkout page
        $peeking = $this->withSession($session2)->get('/checkout/' . $order1['order_number']);
        $peeking->assertStatus(404);

        // Let Buyer 1's 15-minute timer expire -> status check marks order expired & returns item to available
        $past = date('Y-m-d H:i:s', strtotime('-20 minutes'));
        $db->table('orders')->where('id', (int) $order1['id'])->update(['expires_at' => $past]);
        $db->table('items')->where('id', $itemId)->update(['booked_until' => $past]);

        $statusRes = $this->withSession($session1)->get('/checkout/' . $order1['order_number'] . '/status');
        $statusRes->assertStatus(200);
        $statusJson = json_decode($statusRes->getJSON(), true);
        $this->assertTrue($statusJson['expired'] ?? false);
        $this->assertSame(OrderModel::STATUS_EXPIRED, $statusJson['status'] ?? null);

        $freshOrder = model(OrderModel::class)->find((int) $order1['id']);
        $freshItem  = model(ItemModel::class)->find($itemId);
        $this->assertSame(OrderModel::STATUS_EXPIRED, $freshOrder['status']);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $freshItem['status']);
        $this->assertNull($freshItem['booked_by']);
    }
}
