<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\OrderService;
use App\Services\StockLockService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class OrderServiceFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testOrderLifecycleTransitionsAndItemStatuses(): void
    {
        $userModel = model(UserModel::class);
        $buyerId   = (int) $userModel->insert([
            'google_id' => 'g-lifecycle-buyer',
            'name'      => 'Lifecycle Buyer',
            'email'     => 'lifecycle@example.com',
            'role'      => 'buyer',
        ], true);

        $itemModel = model(ItemModel::class);
        $item      = $itemModel->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $this->assertNotNull($item);

        $lockService = new StockLockService();
        $startRes    = $lockService->startCheckout($buyerId, [(int) $item['id']]);
        $this->assertTrue($startRes['ok']);

        $orderModel = model(OrderModel::class);
        $order      = $orderModel->where('order_number', $startRes['order_number'])->first();
        $orderId    = (int) $order['id'];

        $orderService = new OrderService();

        // Cannot confirm before proof is submitted
        $noProofConfirm = $orderService->transition($orderId, OrderModel::STATUS_ORDER_CREATED);
        $this->assertFalse($noProofConfirm['ok']);

        // Cannot ship before payment confirmed
        $prematureShip = $orderService->transition($orderId, OrderModel::STATUS_SHIPPED, [
            'courier'         => 'J&T Express',
            'tracking_number' => 'JT123456',
        ]);
        $this->assertFalse($prematureShip['ok']);

        // Record payment settlement timestamp (as PaymentService does inside transaction)
        \Config\Database::connect()->table('orders')->where('id', $orderId)->update([
            'recipient_name'  => 'Lifecycle Buyer',
            'recipient_phone' => '081234567890',
            'address'         => 'Jl. Braga No. 10',
            'province'        => 'Jawa Barat',
            'city'            => 'Bandung',
            'postal_code'     => '40111',
            'payment_method'  => 'qris',
            'payment_type'    => 'qris',
            'paid_at'         => date('Y-m-d H:i:s'),
        ]);

        // Confirm -> order_created & item sold (and idempotent on second click)
        $confirmRes = $orderService->transition($orderId, OrderModel::STATUS_ORDER_CREATED);
        $this->assertTrue($confirmRes['ok']);
        $confirmAgain = $orderService->transition($orderId, OrderModel::STATUS_ORDER_CREATED);
        $this->assertTrue($confirmAgain['ok']);
        $this->assertTrue($confirmAgain['idempotent'] ?? false);

        $soldItem = $itemModel->find((int) $item['id']);
        $this->assertSame(ItemModel::STATUS_SOLD, $soldItem['status']);
        $this->assertNotNull($soldItem['sold_at']);

        // Ship requires courier & tracking (and idempotent on second click)
        $shipRes = $orderService->transition($orderId, OrderModel::STATUS_SHIPPED, [
            'courier'         => 'SiCepat',
            'tracking_number' => 'SC99887766',
        ]);
        $this->assertTrue($shipRes['ok']);
        $shipAgain = $orderService->transition($orderId, OrderModel::STATUS_SHIPPED, [
            'courier'         => 'SiCepat',
            'tracking_number' => 'SC99887766',
        ]);
        $this->assertTrue($shipAgain['ok']);
        $this->assertTrue($shipAgain['idempotent'] ?? false);

        // Complete (and idempotent on second click)
        $completeRes = $orderService->transition($orderId, OrderModel::STATUS_COMPLETED);
        $this->assertTrue($completeRes['ok']);
        $completeAgain = $orderService->transition($orderId, OrderModel::STATUS_COMPLETED);
        $this->assertTrue($completeAgain['ok']);
        $finalOrder = $orderModel->find($orderId);
        $this->assertSame(OrderModel::STATUS_COMPLETED, $finalOrder['status']);
        $this->assertNotNull($finalOrder['completed_at']);
    }

    public function testRejectOrderReleasesItemsToAvailable(): void
    {
        $userModel = model(UserModel::class);
        $buyerId   = (int) $userModel->insert([
            'google_id' => 'g-reject-buyer',
            'name'      => 'Reject Buyer',
            'email'     => 'reject@example.com',
            'role'      => 'buyer',
        ], true);

        $itemModel = model(ItemModel::class);
        $item      = $itemModel->where('status', ItemModel::STATUS_AVAILABLE)->first();

        $lockService = new StockLockService();
        $startRes    = $lockService->startCheckout($buyerId, [(int) $item['id']]);
        $order       = model(OrderModel::class)->where('order_number', $startRes['order_number'])->first();

        $rejectRes = (new OrderService())->transition((int) $order['id'], OrderModel::STATUS_CANCELLED, [
            'cancel_reason' => 'Nominal transfer tidak sesuai',
        ]);
        $this->assertTrue($rejectRes['ok']);

        $releasedItem = $itemModel->find((int) $item['id']);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $releasedItem['status']);
    }

    public function testNonAdminGets403OnAdminRoutesAndOthersProof(): void
    {
        $userModel = model(UserModel::class);
        $buyerId   = (int) $userModel->insert([
            'google_id' => 'g-nonadmin',
            'name'      => 'Normal Buyer',
            'email'     => 'normal@example.com',
            'role'      => 'buyer',
        ], true);
        $otherId = (int) $userModel->insert([
            'google_id' => 'g-other',
            'name'      => 'Other Buyer',
            'email'     => 'other@example.com',
            'role'      => 'buyer',
        ], true);

        $item = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $res  = (new StockLockService())->startCheckout($otherId, [(int) $item['id']]);

        $session = [
            'user' => [
                'id'    => $buyerId,
                'name'  => 'Normal Buyer',
                'email' => 'normal@example.com',
                'role'  => 'buyer',
            ],
        ];

        // Guest gets redirected to admin login on /admin and to buyer login modal on /orders
        $this->get('/admin')->assertRedirectTo('/admin/login');
        $this->get('/orders')->assertRedirect();
        $this->get('/orders/' . $res['order_number'] . '/proof')->assertRedirect();

        // Buyer is redirected to /admin/login on all /admin URLs, gets 403 on another buyer's proof, and 404 on another buyer's order page
        $this->withSession($session)->get('/admin')->assertRedirectTo('/admin/login');
        $this->withSession($session)->get('/admin/products')->assertRedirectTo('/admin/login');
        $this->withSession($session)->get('/admin/orders')->assertRedirectTo('/admin/login');
        $this->withSession($session)->get('/admin/categories')->assertRedirectTo('/admin/login');
        $this->withSession($session)->get('/orders/' . $res['order_number'])->assertStatus(404);
        $this->withSession($session)->get('/orders/' . $res['order_number'] . '/proof')->assertStatus(403);
    }
}
