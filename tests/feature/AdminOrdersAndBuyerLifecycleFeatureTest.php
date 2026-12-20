<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminModel;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use App\Services\MidtransService;
use App\Services\PaymentService;
use App\Services\StockLockService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class FakePhaseCMidtransService extends MidtransService
{
    public function __construct(
        string $serverKey = 'SB-Mid-server-PHASEC-SECRET',
        string $clientKey = 'SB-Mid-client-PHASEC-PUBLIC'
    ) {
        parent::__construct($serverKey, $clientKey, false);
    }

    public function createSnapTransaction(array $order, array $orderItems, array $user): array
    {
        return [
            'token'        => 'snap-phasec-' . ($order['order_number'] ?? 'ord'),
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/phasec',
        ];
    }

    public function getStatus(string $orderNumber): array
    {
        throw new \RuntimeException('Not called');
    }
}

final class AdminOrdersAndBuyerLifecycleFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private const SERVER_KEY = 'SB-Mid-server-PHASEC-SECRET';
    private const CLIENT_KEY = 'SB-Mid-client-PHASEC-PUBLIC';

    private FakePhaseCMidtransService $fakeMidtrans;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeMidtrans = new FakePhaseCMidtransService(self::SERVER_KEY, self::CLIENT_KEY);
        Services::injectMock('midtrans', $this->fakeMidtrans);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('midtrans');
        parent::tearDown();
    }

    private function createUser(string $role, string $suffix): array
    {
        $id = (int) model(UserModel::class)->insert([
            'google_id' => 'g-pc-' . $role . '-' . $suffix,
            'name'      => ucfirst($role) . ' ' . $suffix,
            'email'     => $role . '-' . $suffix . '@example.com',
            'role'      => $role,
        ], true);

        return model(UserModel::class)->find($id);
    }

    private function signWebhook(array $order, string $txStatus, array $overrides = []): array
    {
        $orderId     = (string) ($overrides['order_id'] ?? $order['order_number']);
        $statusCode  = (string) ($overrides['status_code'] ?? '200');
        $grossAmount = (string) ($overrides['gross_amount'] ?? number_format((int) $order['total'], 2, '.', ''));

        $payload = array_merge([
            'order_id'           => $orderId,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmount,
            'transaction_status' => $txStatus,
            'transaction_id'     => 'mid-tx-phasec-123',
            'payment_type'       => 'qris',
        ], $overrides);

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . self::SERVER_KEY
        );

        return $payload;
    }

    private function createAdminSession(string $suffix): array
    {
        $username = 'admin_' . strtolower($suffix);
        $id       = (int) model(AdminModel::class)->insert([
            'username'        => $username,
            'name'            => 'Admin ' . $suffix,
            'password_hash'   => password_hash('StrongAdminPass123!', PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
        ], true);

        $now = time();

        return [
            AdminAuthService::SESSION_KEY => [
                'id'            => $id,
                'username'      => $username,
                'name'          => 'Admin ' . $suffix,
                'logged_in_at'  => $now,
                'last_activity' => $now,
            ],
        ];
    }

    public function testFullLifecycleWithoutManualPaymentStep(): void
    {
        $buyer = $this->createUser(UserModel::ROLE_BUYER, 'e2e');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();

        $buyerSession = ['user' => ['id' => (int) $buyer['id'], 'name' => $buyer['name'], 'email' => $buyer['email'], 'role' => 'buyer']];
        $adminSession = $this->createAdminSession('e2e');

        // 1. Buyer locks item via checkout/start
        $startRes = $this->withSession($buyerSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/checkout/start', ['item_id' => (int) $item['id']]);
        $startRes->assertRedirect();

        $order = model(OrderModel::class)->where('user_id', (int) $buyer['id'])->orderBy('id', 'DESC')->first();
        $this->assertNotNull($order);

        // 2. Buyer saves shipping & obtains Snap token via POST /checkout/{no}/pay
        $payRes = $this->withSession($buyerSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('/checkout/' . $order['order_number'] . '/pay', [
                'recipient_name'  => 'Buyer E2E',
                'recipient_phone' => '081234567890',
                'address'         => 'Jl. Kemang Selatan No. 9',
                'province'        => 'DKI Jakarta',
                'city'            => 'Jakarta Selatan',
                'postal_code'     => '12730',
            ]);
        $payRes->assertStatus(200);
        $payJson = json_decode($payRes->getJSON(), true);
        $this->assertTrue($payJson['ok'] ?? false);
        $this->assertNotEmpty($payJson['snap_token'] ?? '');

        // 3. Midtrans webhook settles payment -> order_created & item sold WITHOUT admin action
        $webhookRes = $this->withBodyFormat('json')
            ->post('/payment/midtrans/notification', $this->signWebhook($order, 'settlement', ['payment_type' => 'qris']));
        $webhookRes->assertStatus(200);

        $paidOrder = model(OrderModel::class)->find((int) $order['id']);
        $soldItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $paidOrder['status']);
        $this->assertSame(ItemModel::STATUS_SOLD, $soldItem['status']);

        // 4. Admin views /admin/orders -> sees Payment Details (read-only), NO Confirm/Reject buttons
        $adminOrdersRes = $this->withSession($adminSession)->get('/admin/orders?status=order_created');
        $adminOrdersRes->assertStatus(200);
        $adminHtml = $adminOrdersRes->getBody();
        $this->assertStringContainsString($order['order_number'], $adminHtml);
        $this->assertStringContainsString('Payment Details', $adminHtml);
        $this->assertStringContainsString('mid-tx-phasec-123', $adminHtml);
        $this->assertStringNotContainsString('Confirm Verification Valid', $adminHtml);
        $this->assertStringNotContainsString('Reject &amp; Release Items', $adminHtml);
        $this->assertStringNotContainsString(self::SERVER_KEY, $adminHtml);

        // Removed manual confirm & reject routes must return 404
        $confirmRes = $this->withSession($adminSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/orders/' . $order['id'] . '/confirm');
        $confirmRes->assertStatus(404);
        $rejectRes = $this->withSession($adminSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/orders/' . $order['id'] . '/reject');
        $rejectRes->assertStatus(404);

        // 5. Admin ships order with tracking number
        $shipRes = $this->withSession($adminSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/orders/' . $order['id'] . '/ship', [
                'courier'         => 'J&T Express',
                'tracking_number' => 'JT9988776655',
            ]);
        $shipRes->assertRedirect();

        $shippedOrder = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame(OrderModel::STATUS_SHIPPED, $shippedOrder['status']);
        $this->assertSame('JT9988776655', $shippedOrder['tracking_number']);

        // 6. Buyer inspects /orders -> sees QRIS label, tracking number, NO proof thumbnail, NO server key
        $buyerOrdersRes = $this->withSession($buyerSession)->get('/orders?order=' . urlencode($order['order_number']));
        $buyerOrdersRes->assertStatus(200);
        $buyerHtml = $buyerOrdersRes->getBody();
        $this->assertStringContainsString('QRIS', $buyerHtml);
        $this->assertStringContainsString('JT9988776655', $buyerHtml);
        $this->assertStringNotContainsString('Thumbnail bukti pembayaran', $buyerHtml);
        $this->assertStringNotContainsString(self::SERVER_KEY, $buyerHtml);

        // 7. Buyer marks order received (completed)
        $completeRes = $this->withSession($buyerSession)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('/orders/' . $order['order_number'] . '/complete');
        $completeRes->assertRedirect();

        $completedOrder = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame(OrderModel::STATUS_COMPLETED, $completedOrder['status']);
        $this->assertNotNull($completedOrder['completed_at']);
    }

    public function testAdminOverviewAndOrdersShowNeedsRefundAwaitingPaymentAndLegacyReceipt(): void
    {
        $db    = \Config\Database::connect();
        $b1    = $this->createUser(UserModel::ROLE_BUYER, 'active');
        $b2    = $this->createUser(UserModel::ROLE_BUYER, 'refund');
        $b3    = $this->createUser(UserModel::ROLE_BUYER, 'legacy');
        $items = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->findAll(3);

        $lock = new StockLockService($db, $this->fakeMidtrans);
        $o1   = $lock->startCheckout((int) $b1['id'], [(int) $items[0]['id']]);
        $o2   = $lock->startCheckout((int) $b2['id'], [(int) $items[1]['id']]);
        $o3   = $lock->startCheckout((int) $b3['id'], [(int) $items[2]['id']]);

        // Flag order 2 as expired + needs_refund=1
        $db->table('orders')->where('order_number', $o2['order_number'])->update([
            'status'             => OrderModel::STATUS_EXPIRED,
            'midtrans_order_id'  => $o2['order_number'],
            'transaction_id'     => 'tx-refund-999',
            'transaction_status' => 'settlement',
            'payment_type'       => 'gopay',
            'needs_refund'       => 1,
        ]);

        // Mark order 3 as a legacy order with payment_proof_path
        $db->table('orders')->where('order_number', $o3['order_number'])->update([
            'status'             => OrderModel::STATUS_ORDER_CREATED,
            'payment_method'     => 'bca',
            'payment_proof_path' => 'proofs/legacy-old.jpg',
            'paid_at'            => date('Y-m-d H:i:s'),
            'confirmed_at'       => date('Y-m-d H:i:s'),
        ]);

        $adminSession = $this->createAdminSession('dash');

        // Overview shows Awaiting Payment, Needs Refund alert + Midtrans Dashboard instruction
        $overviewRes = $this->withSession($adminSession)->get('/admin');
        $overviewRes->assertStatus(200);
        $overviewHtml = $overviewRes->getBody();
        $this->assertStringContainsString('Awaiting Payment', $overviewHtml);
        $this->assertStringNotContainsString('Awaiting Verify', $overviewHtml);
        $this->assertStringContainsString('Needs Refund', $overviewHtml);
        $this->assertStringContainsString('Midtrans Dashboard', $overviewHtml);
        $this->assertStringContainsString('tx-refund-999', $overviewHtml);

        // Filter awaiting_payment returns ONLY active unpaid lock (order 1)
        $awaitRes = $this->withSession($adminSession)->get('/admin/orders?status=awaiting_payment');
        $awaitRes->assertStatus(200);
        $this->assertStringContainsString($o1['order_number'], $awaitRes->getBody());
        $this->assertStringNotContainsString($o2['order_number'], $awaitRes->getBody());
        $this->assertStringNotContainsString($o3['order_number'], $awaitRes->getBody());

        // Filter needs_refund returns ONLY refund-flagged order (order 2)
        $refundRes = $this->withSession($adminSession)->get('/admin/orders?status=needs_refund');
        $refundRes->assertStatus(200);
        $this->assertStringContainsString($o2['order_number'], $refundRes->getBody());
        $this->assertStringContainsString('Needs Refund', $refundRes->getBody());
        $this->assertStringNotContainsString($o1['order_number'], $refundRes->getBody());

        // Legacy order still renders read-only Legacy Receipt without breaking
        $allRes = $this->withSession($adminSession)->get('/admin/orders');
        $allRes->assertStatus(200);
        $this->assertStringContainsString('Legacy Receipt', $allRes->getBody());
        $this->assertStringContainsString($o3['order_number'], $allRes->getBody());
    }

    public function testBuyerMyOrdersResumeSnapAndPendingState(): void
    {
        $db    = \Config\Database::connect();
        $buyer = $this->createUser(UserModel::ROLE_BUYER, 'resume');
        $item  = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();

        $lock  = new StockLockService($db, $this->fakeMidtrans);
        $start = $lock->startCheckout((int) $buyer['id'], [(int) $item['id']]);

        $db->table('orders')->where('order_number', $start['order_number'])->update([
            'midtrans_order_id'  => $start['order_number'],
            'snap_token'         => 'snap-stored-token-abc',
            'payment_type'       => 'bank_transfer',
            'payment_method'     => 'bank_transfer',
            'transaction_status' => 'pending',
        ]);

        $buyerSession = ['user' => ['id' => (int) $buyer['id'], 'name' => $buyer['name'], 'email' => $buyer['email'], 'role' => 'buyer']];
        $res          = $this->withSession($buyerSession)->get('/orders?order=' . urlencode($start['order_number']));
        $res->assertStatus(200);
        $html = $res->getBody();

        $this->assertStringContainsString('Lanjutkan Pembayaran', $html);
        $this->assertStringContainsString('data-resume-snap="snap-stored-token-abc"', $html);
        $this->assertStringContainsString('Pembayaran sedang diproses', $html);
        $this->assertStringContainsString('Virtual Account / Transfer Bank', $html);
        $this->assertStringContainsString('https://app.sandbox.midtrans.com/snap/snap.js', $html);
        $this->assertStringNotContainsString('Bukti diterima, menunggu verifikasi', $html);
        $this->assertStringNotContainsString(self::SERVER_KEY, $html);
    }

    public function testLegacyManualPaymentConfigAndDeadCodeRemovedAndAuditSanitizesSecrets(): void
    {
        $envExample = (string) file_get_contents(ROOTPATH . '.env.example');
        $readme     = (string) file_get_contents(ROOTPATH . 'README.md');

        foreach (['BANK_BCA_NUMBER', 'BANK_BCA_NAME', 'QRIS_IMAGE_PATH', 'qris-placeholder'] as $removed) {
            $this->assertStringNotContainsString($removed, $envExample);
            $this->assertStringNotContainsString($removed, $readme);
        }

        $this->assertFileDoesNotExist(FCPATH . 'assets/images/qris-placeholder.svg');
        $this->assertFalse(method_exists(StockLockService::class, 'submitPayment'));

        // Audit payload sanitizer strips unexpected secret keys
        $sanitized = PaymentService::sanitizePayloadForAudit([
            'order_id'           => 'PKT-ORD-2026-0001',
            'transaction_status' => 'settlement',
            'server_key'         => 'SHOULD-BE-STRIPPED',
            'nested'             => ['authorization' => 'Bearer secret', 'safe' => 'ok'],
        ]);
        $this->assertArrayNotHasKey('server_key', $sanitized);
        $this->assertArrayNotHasKey('authorization', $sanitized['nested']);
        $this->assertSame('ok', $sanitized['nested']['safe']);
    }
}
