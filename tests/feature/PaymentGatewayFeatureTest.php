<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\PaymentNotificationModel;
use App\Models\UserModel;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockLockService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class FakeMidtransService extends MidtransService
{
    /** @var array<string, array<string, mixed>|\Throwable> */
    public array $statusMap = [];

    public int $getStatusCalls = 0;

    public function __construct(string $serverKey = 'SB-Mid-server-FAKE', string $clientKey = 'SB-Mid-client-FAKE')
    {
        parent::__construct($serverKey, $clientKey, false);
    }

    public function createSnapTransaction(array $order, array $orderItems, array $user): array
    {
        return [
            'token'        => 'snap-token-' . ($order['order_number'] ?? 'test'),
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/fake',
        ];
    }

    public function getStatus(string $orderNumber): array
    {
        $this->getStatusCalls++;

        if (! array_key_exists($orderNumber, $this->statusMap)) {
            throw new \RuntimeException('Fake Midtrans status not mocked for ' . $orderNumber);
        }

        $entry = $this->statusMap[$orderNumber];
        if ($entry instanceof \Throwable) {
            throw $entry;
        }

        return $entry;
    }
}

final class PaymentGatewayFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private const FAKE_SERVER_KEY = 'SB-Mid-server-FAKE';

    private function createBuyer(string $suffix): int
    {
        return (int) model(UserModel::class)->insert([
            'google_id' => 'g-pg-' . $suffix,
            'name'      => 'Buyer ' . $suffix,
            'email'     => 'buyer-' . $suffix . '@example.com',
            'role'      => UserModel::ROLE_BUYER,
        ], true);
    }

    /**
     * @param list<int> $itemIds
     *
     * @return array<string, mixed>
     */
    private function createLockedOrder(int $buyerId, array $itemIds, ?StockLockService $lockService = null): array
    {
        $lockService ??= new StockLockService();
        $res = $lockService->startCheckout($buyerId, $itemIds);
        $this->assertTrue($res['ok'], $res['message'] ?? 'startCheckout failed');

        $order = model(OrderModel::class)->where('order_number', $res['order_number'])->first();
        $this->assertNotNull($order);

        return $order;
    }

    /**
     * Build a signed Midtrans webhook payload.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function signedPayload(array $order, string $txStatus, array $overrides = []): array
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

    public function testSettlementConfirmsOrderMarksItemsSoldAndIsIdempotent(): void
    {
        $buyerId = $this->createBuyer('settle');
        $item    = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order   = $this->createLockedOrder($buyerId, [(int) $item['id']]);

        $midtrans       = new FakeMidtransService(self::FAKE_SERVER_KEY);
        $paymentService = new PaymentService(null, null, $midtrans);

        $payload = $this->signedPayload($order, 'settlement', [
            'payment_type'   => 'gopay',
            'transaction_id' => 'mid-tx-001',
        ]);

        $res1 = $paymentService->applyGatewayStatus($order['order_number'], $payload, 'webhook');
        $this->assertTrue($res1['ok']);
        $this->assertSame('settled', $res1['action']);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);

        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $freshOrder['status']);
        $this->assertNotNull($freshOrder['paid_at']);
        $this->assertNotNull($freshOrder['confirmed_at']);
        $this->assertSame('gopay', $freshOrder['payment_type']);
        $this->assertSame('gopay', $freshOrder['payment_method']);
        $this->assertSame('mid-tx-001', $freshOrder['transaction_id']);
        $this->assertSame('settlement', $freshOrder['transaction_status']);
        $this->assertSame($order['order_number'], $freshOrder['midtrans_order_id']);
        $this->assertSame(0, (int) $freshOrder['needs_refund']);

        $this->assertSame(ItemModel::STATUS_SOLD, $freshItem['status']);
        $this->assertNotNull($freshItem['sold_at']);
        $this->assertNull($freshItem['booked_by']);
        $this->assertNull($freshItem['booked_until']);

        // Second identical settlement delivery -> idempotent no-op
        $confirmedAtBefore = $freshOrder['confirmed_at'];
        $res2              = $paymentService->applyGatewayStatus($order['order_number'], $payload, 'webhook');
        $this->assertTrue($res2['ok']);
        $this->assertTrue($res2['idempotent'] ?? false);
        $this->assertSame('noop', $res2['action']);

        $afterSecond = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame($confirmedAtBefore, $afterSecond['confirmed_at']);

        // Both notifications logged in payment_notifications audit table
        $logs = model(PaymentNotificationModel::class)->getByOrderNumber($order['order_number']);
        $this->assertCount(2, $logs);
        $this->assertSame(1, (int) $logs[0]['signature_valid']);
        $this->assertSame((int) $order['id'], (int) $logs[0]['order_id']);
    }

    public function testCaptureChallengeKeepsLockAndCaptureAcceptSettles(): void
    {
        $buyerId = $this->createBuyer('capture');
        $item    = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order   = $this->createLockedOrder($buyerId, [(int) $item['id']]);

        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        // Capture with fraud_status=challenge -> keep lock, store transaction_status only
        $challengePayload = $this->signedPayload($order, 'capture', [
            'fraud_status' => 'challenge',
            'payment_type' => 'credit_card',
        ]);
        $resChallenge = $paymentService->applyGatewayStatus($order['order_number'], $challengePayload, 'webhook');
        $this->assertTrue($resChallenge['ok']);
        $this->assertSame('pending', $resChallenge['action']);

        $midOrder = model(OrderModel::class)->find((int) $order['id']);
        $midItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $midOrder['status']);
        $this->assertSame('capture', $midOrder['transaction_status']);
        $this->assertNull($midOrder['paid_at']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $midItem['status']);

        // Capture with fraud_status=accept -> settles and marks sold
        $acceptPayload = $this->signedPayload($order, 'capture', [
            'fraud_status'   => 'accept',
            'payment_type'   => 'credit_card',
            'transaction_id' => 'cc-tx-99',
        ]);
        $resAccept = $paymentService->applyGatewayStatus($order['order_number'], $acceptPayload, 'webhook');
        $this->assertTrue($resAccept['ok']);
        $this->assertSame('settled', $resAccept['action']);

        $finalOrder = model(OrderModel::class)->find((int) $order['id']);
        $finalItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $finalOrder['status']);
        $this->assertSame(ItemModel::STATUS_SOLD, $finalItem['status']);
    }

    public function testPendingStoresTransactionStatusOnlyAndRetainsLock(): void
    {
        $buyerId = $this->createBuyer('pending');
        $item    = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order   = $this->createLockedOrder($buyerId, [(int) $item['id']]);

        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));
        $payload        = $this->signedPayload($order, 'pending', [
            'status_code'  => '201',
            'payment_type' => 'bank_transfer',
        ]);

        $res = $paymentService->applyGatewayStatus($order['order_number'], $payload, 'webhook');
        $this->assertTrue($res['ok']);
        $this->assertSame('pending', $res['action']);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $freshOrder['status']);
        $this->assertSame('pending', $freshOrder['transaction_status']);
        $this->assertNull($freshOrder['paid_at']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $freshItem['status']);
    }

    public function testDenyCancelFailureAndExpireReleaseItems(): void
    {
        $items          = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->findAll(4);
        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        $cases = [
            ['tx' => 'deny', 'expected' => OrderModel::STATUS_CANCELLED, 'action' => 'cancelled'],
            ['tx' => 'cancel', 'expected' => OrderModel::STATUS_CANCELLED, 'action' => 'cancelled'],
            ['tx' => 'failure', 'expected' => OrderModel::STATUS_CANCELLED, 'action' => 'cancelled'],
            ['tx' => 'expire', 'expected' => OrderModel::STATUS_EXPIRED, 'action' => 'expired'],
        ];

        foreach ($cases as $idx => $case) {
            $buyerId = $this->createBuyer('fail-' . $case['tx']);
            $order   = $this->createLockedOrder($buyerId, [(int) $items[$idx]['id']]);
            $payload = $this->signedPayload($order, $case['tx'], ['status_code' => '202']);

            $res = $paymentService->applyGatewayStatus($order['order_number'], $payload, 'webhook');
            $this->assertTrue($res['ok']);
            $this->assertSame($case['action'], $res['action']);

            $freshOrder = model(OrderModel::class)->find((int) $order['id']);
            $freshItem  = model(ItemModel::class)->find((int) $items[$idx]['id']);

            $this->assertSame($case['expected'], $freshOrder['status']);
            $this->assertSame($case['tx'], $freshOrder['transaction_status']);
            $this->assertSame(ItemModel::STATUS_AVAILABLE, $freshItem['status']);
            $this->assertNull($freshItem['booked_by']);
            $this->assertNull($freshItem['booked_until']);
        }
    }

    public function testRefundPartialRefundAndChargebackLogStatusWithoutChangingOrderState(): void
    {
        $buyerId        = $this->createBuyer('post-settle');
        $item           = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order          = $this->createLockedOrder($buyerId, [(int) $item['id']]);
        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        // First settle the order
        $paymentService->applyGatewayStatus($order['order_number'], $this->signedPayload($order, 'settlement'), 'webhook');

        foreach (['partial_refund', 'refund', 'chargeback'] as $postStatus) {
            $res = $paymentService->applyGatewayStatus(
                $order['order_number'],
                $this->signedPayload($order, $postStatus),
                'webhook'
            );
            $this->assertTrue($res['ok']);
            $this->assertSame('post_settlement_logged', $res['action']);

            $freshOrder = model(OrderModel::class)->find((int) $order['id']);
            $freshItem  = model(ItemModel::class)->find((int) $item['id']);

            $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $freshOrder['status']);
            $this->assertSame($postStatus, $freshOrder['transaction_status']);
            $this->assertSame(ItemModel::STATUS_SOLD, $freshItem['status']);
        }
    }

    public function testLateSettlementSucceedsWhenAllItemsAreStillAvailable(): void
    {
        $buyerId        = $this->createBuyer('late-ok');
        $items          = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->findAll(2);
        $itemIds        = [(int) $items[0]['id'], (int) $items[1]['id']];
        $order          = $this->createLockedOrder($buyerId, $itemIds);
        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        // Expire the order first so items return to available
        $expireRes = (new OrderService())->transition((int) $order['id'], OrderModel::STATUS_EXPIRED);
        $this->assertTrue($expireRes['ok']);

        // Late settlement arrives while both items are still available
        $res = $paymentService->applyGatewayStatus(
            $order['order_number'],
            $this->signedPayload($order, 'settlement', ['payment_type' => 'bank_transfer']),
            'webhook'
        );

        $this->assertTrue($res['ok']);
        $this->assertSame('late_settled', $res['action']);
        $this->assertFalse($res['needs_refund'] ?? true);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $freshOrder['status']);
        $this->assertSame(0, (int) $freshOrder['needs_refund']);
        $this->assertNotNull($freshOrder['paid_at']);
        $this->assertNotNull($freshOrder['confirmed_at']);
        $this->assertSame('bank_transfer', $freshOrder['payment_type']);

        foreach ($itemIds as $id) {
            $row = model(ItemModel::class)->find($id);
            $this->assertSame(ItemModel::STATUS_SOLD, $row['status']);
            $this->assertNotNull($row['sold_at']);
        }
    }

    public function testLateSettlementConflictRollsBackAllClaimsAndFlagsNeedsRefund(): void
    {
        $buyer1Id       = $this->createBuyer('late-conflict-1');
        $buyer2Id       = $this->createBuyer('late-conflict-2');
        $items          = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->findAll(2);
        $item1Id        = (int) $items[0]['id'];
        $item2Id        = (int) $items[1]['id'];
        $order1         = $this->createLockedOrder($buyer1Id, [$item1Id, $item2Id]);
        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        // Expire buyer 1's order -> both items return to available
        $expireRes = (new OrderService())->transition((int) $order1['id'], OrderModel::STATUS_EXPIRED);
        $this->assertTrue($expireRes['ok']);

        // Buyer 2 locks item #2 before buyer 1's late settlement arrives
        $this->createLockedOrder($buyer2Id, [$item2Id]);

        // Late settlement for buyer 1's expired order fails atomically
        $res = $paymentService->applyGatewayStatus(
            $order1['order_number'],
            $this->signedPayload($order1, 'settlement', ['payment_type' => 'qris']),
            'webhook'
        );

        $this->assertFalse($res['ok']);
        $this->assertSame('late_settlement_conflict', $res['action']);
        $this->assertTrue($res['needs_refund'] ?? false);

        $freshOrder1 = model(OrderModel::class)->find((int) $order1['id']);
        $this->assertSame(OrderModel::STATUS_EXPIRED, $freshOrder1['status']);
        $this->assertSame('settlement', $freshOrder1['transaction_status']);
        $this->assertSame(1, (int) $freshOrder1['needs_refund']);

        // Savepoint rollback ensured item #1 was NOT partially marked sold
        $freshItem1 = model(ItemModel::class)->find($item1Id);
        $freshItem2 = model(ItemModel::class)->find($item2Id);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $freshItem1['status']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $freshItem2['status']);
        $this->assertSame($buyer2Id, (int) $freshItem2['booked_by']);
    }

    public function testGrossAmountMismatchDoesNotChangeStateAndFlagsRefundOnlyWhenSettled(): void
    {
        $buyerId        = $this->createBuyer('mismatch');
        $item           = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $order          = $this->createLockedOrder($buyerId, [(int) $item['id']]);
        $paymentService = new PaymentService(null, null, new FakeMidtransService(self::FAKE_SERVER_KEY));

        // 1. Pending with mismatched amount -> state unchanged, needs_refund stays 0
        $wrongPending = $this->signedPayload($order, 'pending', [
            'gross_amount' => '1000.00',
        ]);
        $resPending = $paymentService->applyGatewayStatus($order['order_number'], $wrongPending, 'webhook');
        $this->assertFalse($resPending['ok']);
        $this->assertTrue($resPending['amount_mismatch'] ?? false);
        $this->assertFalse($resPending['needs_refund'] ?? true);

        $midOrder = model(OrderModel::class)->find((int) $order['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $midOrder['status']);
        $this->assertSame(0, (int) $midOrder['needs_refund']);

        // 2. Settled with mismatched amount -> state STILL unchanged, needs_refund becomes 1
        $wrongSettled = $this->signedPayload($order, 'settlement', [
            'gross_amount' => '1000.00',
        ]);
        $resSettled = $paymentService->applyGatewayStatus($order['order_number'], $wrongSettled, 'webhook');
        $this->assertFalse($resSettled['ok']);
        $this->assertTrue($resSettled['amount_mismatch'] ?? false);
        $this->assertTrue($resSettled['needs_refund'] ?? false);

        $finalOrder = model(OrderModel::class)->find((int) $order['id']);
        $finalItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $finalOrder['status']);
        $this->assertSame(1, (int) $finalOrder['needs_refund']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $finalItem['status']);
    }

    public function testReleaseExpiredSettlesMidtransOrderInsteadOfExpiringWhenGatewayReportsSettlement(): void
    {
        $db       = \Config\Database::connect();
        $buyerId  = $this->createBuyer('align-settle');
        $item     = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $midtrans = new FakeMidtransService(self::FAKE_SERVER_KEY);
        $payment  = new PaymentService($db, new OrderService($db), $midtrans);
        $lock     = new StockLockService($db, $midtrans, $payment);

        $order = $this->createLockedOrder($buyerId, [(int) $item['id']], $lock);

        // Simulate Snap token created (midtrans_order_id set) and local lock expired
        $past = date('Y-m-d H:i:s', strtotime('-20 minutes'));
        $db->table('orders')->where('id', (int) $order['id'])->update([
            'midtrans_order_id' => $order['order_number'],
            'snap_token'        => 'snap-token-123',
            'expires_at'        => $past,
        ]);
        $db->table('items')->where('id', (int) $item['id'])->update(['booked_until' => $past]);

        $midtrans->statusMap[$order['order_number']] = $this->signedPayload($order, 'settlement', [
            'payment_type' => 'qris',
        ]);

        $released = $lock->releaseExpired();

        $this->assertSame(0, $released);
        $this->assertSame(1, $midtrans->getStatusCalls);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $freshOrder['status']);
        $this->assertSame(ItemModel::STATUS_SOLD, $freshItem['status']);
    }

    public function testReleaseExpiredExpiresNormallyWhenGatewayStatusApiFails(): void
    {
        $db       = \Config\Database::connect();
        $buyerId  = $this->createBuyer('align-fail');
        $item     = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $midtrans = new FakeMidtransService(self::FAKE_SERVER_KEY);
        $payment  = new PaymentService($db, new OrderService($db), $midtrans);
        $lock     = new StockLockService($db, $midtrans, $payment);

        $order = $this->createLockedOrder($buyerId, [(int) $item['id']], $lock);

        $past = date('Y-m-d H:i:s', strtotime('-20 minutes'));
        $db->table('orders')->where('id', (int) $order['id'])->update([
            'midtrans_order_id' => $order['order_number'],
            'snap_token'        => 'snap-token-err',
            'expires_at'        => $past,
        ]);
        $db->table('items')->where('id', (int) $item['id'])->update(['booked_until' => $past]);

        $midtrans->statusMap[$order['order_number']] = new \RuntimeException('Midtrans 503 Service Unavailable');

        $released = $lock->releaseExpired();

        $this->assertSame(1, $released);
        $this->assertSame(1, $midtrans->getStatusCalls);

        $freshOrder = model(OrderModel::class)->find((int) $order['id']);
        $freshItem  = model(ItemModel::class)->find((int) $item['id']);
        $this->assertSame(OrderModel::STATUS_EXPIRED, $freshOrder['status']);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $freshItem['status']);
    }

    public function testStartCheckoutNeverStealsItemsOfSettledOrStillValidGatewayOrder(): void
    {
        $db       = \Config\Database::connect();
        $buyer1Id = $this->createBuyer('owner-1');
        $buyer2Id = $this->createBuyer('challenger-2');
        $buyer3Id = $this->createBuyer('owner-3');
        $items    = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->findAll(2);
        $item1Id  = (int) $items[0]['id'];
        $item2Id  = (int) $items[1]['id'];

        $midtrans = new FakeMidtransService(self::FAKE_SERVER_KEY);
        $payment  = new PaymentService($db, new OrderService($db), $midtrans);
        $lock     = new StockLockService($db, $midtrans, $payment);

        // Case A: Buyer 1's order has midtrans_order_id, expires_at < now & booked_until < now,
        //         but Midtrans already settled it (missed webhook).
        $orderSettled = $this->createLockedOrder($buyer1Id, [$item1Id], $lock);
        $past         = date('Y-m-d H:i:s', strtotime('-5 minutes'));
        $db->table('orders')->where('id', (int) $orderSettled['id'])->update([
            'midtrans_order_id' => $orderSettled['order_number'],
            'expires_at'        => $past,
        ]);
        $db->table('items')->where('id', $item1Id)->update(['booked_until' => $past]);
        $midtrans->statusMap[$orderSettled['order_number']] = $this->signedPayload($orderSettled, 'settlement');

        $attemptA = $lock->startCheckout($buyer2Id, [$item1Id]);
        $this->assertFalse($attemptA['ok']);
        $this->assertSame($item1Id, $attemptA['failedItemId']);

        $settledItemRow  = model(ItemModel::class)->find($item1Id);
        $settledOrderRow = model(OrderModel::class)->find((int) $orderSettled['id']);
        $this->assertSame(ItemModel::STATUS_SOLD, $settledItemRow['status']);
        $this->assertSame(OrderModel::STATUS_ORDER_CREATED, $settledOrderRow['status']);

        // Case B: Buyer 3 has an awaiting_payment order with a still-valid gateway transaction
        //         (midtrans_order_id set, expires_at in the future) while items.booked_until drifted into the past.
        $orderValid = $this->createLockedOrder($buyer3Id, [$item2Id], $lock);
        $db->table('orders')->where('id', (int) $orderValid['id'])->update([
            'midtrans_order_id'  => $orderValid['order_number'],
            'transaction_status' => 'pending',
            'expires_at'         => date('Y-m-d H:i:s', strtotime('+10 minutes')),
        ]);
        $db->table('items')->where('id', $item2Id)->update(['booked_until' => $past]);

        $attemptB = $lock->startCheckout($buyer2Id, [$item2Id]);
        $this->assertFalse($attemptB['ok']);
        $this->assertSame($item2Id, $attemptB['failedItemId']);

        $stillBookedItem = model(ItemModel::class)->find($item2Id);
        $this->assertSame(ItemModel::STATUS_BOOKED, $stillBookedItem['status']);
        $this->assertSame($buyer3Id, (int) $stillBookedItem['booked_by']);
    }

    public function testMigrationUpgradesExistingLegacyOrdersWithoutDataLoss(): void
    {
        $db      = \Config\Database::connect();
        $runner  = \Config\Services::migrations(null, $db, false);
        $runner->setNamespace('App');

        // Roll back only migration 000008 so orders.payment_method returns to ENUM('bca','qris')
        $this->assertTrue($runner->regress(0, 'tests'));
        $runner->setNamespace('App');

        // Run migrations 000001..000007 (pre-Midtrans schema)
        $migrations = $runner->findMigrations();
        foreach ($migrations as $version => $migration) {
            if ($version === '2026-12-07-000008') {
                continue;
            }
            $runner->force($migration->path, 'App', 'tests');
        }

        // Insert a user and two legacy orders ('bca' and 'qris') with payment_proof_path
        $now = date('Y-m-d H:i:s');
        $db->table('users')->insert([
            'google_id'  => 'g-legacy-mig',
            'name'       => 'Legacy Buyer',
            'email'      => 'legacy-mig@example.com',
            'role'       => 'buyer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $userId = (int) $db->insertID();

        $baseOrder = [
            'user_id'         => $userId,
            'status'          => OrderModel::STATUS_ORDER_CREATED,
            'recipient_name'  => 'Legacy Buyer',
            'recipient_phone' => '0812000000',
            'address'         => 'Jl. Legacy No. 1',
            'province'        => 'DKI Jakarta',
            'city'            => 'Jakarta',
            'postal_code'     => '12190',
            'subtotal'        => 150000,
            'shipping_fee'    => 18000,
            'discount'        => 0,
            'total'           => 168000,
            'paid_at'         => $now,
            'confirmed_at'    => $now,
            'expires_at'      => $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $db->table('orders')->insert(array_merge($baseOrder, [
            'order_number'       => 'PKT-ORD-2026-9001',
            'payment_method'     => 'bca',
            'payment_proof_path' => 'proofs/legacy-bca.jpg',
        ]));
        $db->table('orders')->insert(array_merge($baseOrder, [
            'order_number'       => 'PKT-ORD-2026-9002',
            'payment_method'     => 'qris',
            'payment_proof_path' => 'proofs/legacy-qris.jpg',
        ]));

        // Apply migration 000008 on top of the DB containing existing legacy rows
        $this->assertTrue($runner->latest('tests'));

        // Verify legacy rows survived intact with new columns defaulted properly
        $bcaRow  = $db->table('orders')->where('order_number', 'PKT-ORD-2026-9001')->get()->getRowArray();
        $qrisRow = $db->table('orders')->where('order_number', 'PKT-ORD-2026-9002')->get()->getRowArray();

        $this->assertNotNull($bcaRow);
        $this->assertSame('bca', $bcaRow['payment_method']);
        $this->assertSame('proofs/legacy-bca.jpg', $bcaRow['payment_proof_path']);
        $this->assertSame(0, (int) $bcaRow['needs_refund']);
        $this->assertNull($bcaRow['midtrans_order_id']);

        $this->assertNotNull($qrisRow);
        $this->assertSame('qris', $qrisRow['payment_method']);
        $this->assertSame('proofs/legacy-qris.jpg', $qrisRow['payment_proof_path']);

        // Verify VARCHAR(40) accepts gateway payment methods like 'bank_transfer' and payment_notifications exists
        $db->table('orders')->insert(array_merge($baseOrder, [
            'order_number'       => 'PKT-ORD-2026-9003',
            'midtrans_order_id'  => 'PKT-ORD-2026-9003',
            'payment_method'     => 'bank_transfer',
            'payment_type'       => 'bank_transfer',
            'transaction_status' => 'settlement',
        ]));
        $gwRow = $db->table('orders')->where('order_number', 'PKT-ORD-2026-9003')->get()->getRowArray();
        $this->assertSame('bank_transfer', $gwRow['payment_method']);
        $this->assertTrue($db->tableExists('payment_notifications'));
    }
}
