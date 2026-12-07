<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\StockLockService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class StockLockFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testConcurrentClaimAllowsOnlyOneWinner(): void
    {
        $userModel = model(UserModel::class);
        $user1Id   = (int) $userModel->insert([
            'google_id' => 'g-buyer-1',
            'name'      => 'Buyer One',
            'email'     => 'buyer1@example.com',
            'role'      => 'buyer',
        ], true);
        $user2Id = (int) $userModel->insert([
            'google_id' => 'g-buyer-2',
            'name'      => 'Buyer Two',
            'email'     => 'buyer2@example.com',
            'role'      => 'buyer',
        ], true);

        $itemModel = model(ItemModel::class);
        $item      = $itemModel->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $this->assertNotNull($item);

        $lockService = new StockLockService();

        $res1 = $lockService->startCheckout($user1Id, [(int) $item['id']]);
        $this->assertTrue($res1['ok']);
        $this->assertNotEmpty($res1['order_number']);

        $res2 = $lockService->startCheckout($user2Id, [(int) $item['id']]);
        $this->assertFalse($res2['ok']);
        $this->assertSame((int) $item['id'], $res2['failedItemId']);

        $locked = $itemModel->find((int) $item['id']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $locked['status']);
        $this->assertSame($user1Id, (int) $locked['booked_by']);
    }

    public function testReleaseExpiredFreesUnpaidLocksAndIgnoresPaidOrders(): void
    {
        $db        = \Config\Database::connect();
        $userModel = model(UserModel::class);
        $user1Id   = (int) $userModel->insert([
            'google_id' => 'g-exp-1',
            'name'      => 'Expired Buyer',
            'email'     => 'expired@example.com',
            'role'      => 'buyer',
        ], true);
        $user2Id = (int) $userModel->insert([
            'google_id' => 'g-paid-2',
            'name'      => 'Paid Buyer',
            'email'     => 'paid@example.com',
            'role'      => 'buyer',
        ], true);

        $itemModel  = model(ItemModel::class);
        $availItems = $itemModel->where('status', ItemModel::STATUS_AVAILABLE)->findAll(2);
        $this->assertCount(2, $availItems);

        $lockService = new StockLockService();
        $resUnpaid   = $lockService->startCheckout($user1Id, [(int) $availItems[0]['id']]);
        $resPaid     = $lockService->startCheckout($user2Id, [(int) $availItems[1]['id']]);
        $this->assertTrue($resUnpaid['ok']);
        $this->assertTrue($resPaid['ok']);

        // Mark user2's order as already paid (e.g., legacy paid order awaiting processing) before expiry
        $db->table('orders')->where('order_number', $resPaid['order_number'])->update([
            'recipient_name'     => 'Paid Buyer',
            'recipient_phone'    => '081234567890',
            'address'            => 'Jl. Sudirman No. 1',
            'province'           => 'DKI Jakarta',
            'city'               => 'Jakarta Selatan',
            'postal_code'        => '12190',
            'payment_method'     => 'qris',
            'payment_proof_path' => 'proofs/fake.jpg',
            'paid_at'            => date('Y-m-d H:i:s'),
        ]);

        // Force both orders' expires_at into the past
        $past = date('Y-m-d H:i:s', strtotime('-20 minutes'));
        $db->table('orders')->update(['expires_at' => $past]);
        $db->table('items')->where('id', (int) $availItems[0]['id'])->update(['booked_until' => $past]);
        $db->table('items')->where('id', (int) $availItems[1]['id'])->update(['booked_until' => $past]);

        $lockService->releaseExpired();

        $orderModel   = model(OrderModel::class);
        $unpaidOrder  = $orderModel->where('order_number', $resUnpaid['order_number'])->first();
        $paidOrder    = $orderModel->where('order_number', $resPaid['order_number'])->first();
        $releasedItem = $itemModel->find((int) $availItems[0]['id']);
        $paidItem     = $itemModel->find((int) $availItems[1]['id']);

        $this->assertSame(OrderModel::STATUS_EXPIRED, $unpaidOrder['status']);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $releasedItem['status']);
        $this->assertNull($releasedItem['booked_by']);

        $this->assertSame(OrderModel::STATUS_AWAITING_PAYMENT, $paidOrder['status']);
        $this->assertSame(ItemModel::STATUS_BOOKED, $paidItem['status']);
    }
}
