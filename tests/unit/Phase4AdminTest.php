<?php

use App\Filters\AdminFilter;
use App\Models\AdminModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use App\Services\OrderService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

final class Phase4AdminTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        helper(['currency', 'url', 'form']);
    }

    public function testOrderServiceAllowedTransitionsMatrix(): void
    {
        $mockDb  = $this->createMock(BaseConnection::class);
        $service = new OrderService($mockDb);

        // Allowed transitions
        $this->assertTrue($service->canTransition(OrderModel::STATUS_AWAITING_PAYMENT, OrderModel::STATUS_ORDER_CREATED));
        $this->assertTrue($service->canTransition(OrderModel::STATUS_AWAITING_PAYMENT, OrderModel::STATUS_CANCELLED));
        $this->assertTrue($service->canTransition(OrderModel::STATUS_AWAITING_PAYMENT, OrderModel::STATUS_EXPIRED));
        $this->assertTrue($service->canTransition(OrderModel::STATUS_ORDER_CREATED, OrderModel::STATUS_SHIPPED));
        $this->assertTrue($service->canTransition(OrderModel::STATUS_SHIPPED, OrderModel::STATUS_COMPLETED));

        // Disallowed transitions
        $this->assertFalse($service->canTransition(OrderModel::STATUS_AWAITING_PAYMENT, OrderModel::STATUS_SHIPPED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_AWAITING_PAYMENT, OrderModel::STATUS_COMPLETED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_ORDER_CREATED, OrderModel::STATUS_CANCELLED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_ORDER_CREATED, OrderModel::STATUS_COMPLETED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_SHIPPED, OrderModel::STATUS_CANCELLED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_COMPLETED, OrderModel::STATUS_SHIPPED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_CANCELLED, OrderModel::STATUS_ORDER_CREATED));
        $this->assertFalse($service->canTransition(OrderModel::STATUS_EXPIRED, OrderModel::STATUS_ORDER_CREATED));
    }

    public function testAdminFilterRedirectsGuestAndBuyerToAdminLoginAndAllowsAdmin(): void
    {
        $adminModel = model(AdminModel::class);
        $adminId    = (int) $adminModel->insert([
            'username'        => 'ops_admin',
            'name'            => 'Ops Admin',
            'password_hash'   => password_hash('ValidAdminPass123!', PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
        ], true);

        $filter  = new AdminFilter();
        $request = Services::incomingrequest(null, false);
        $request->getUri()->setPath('admin/orders');

        // 1. Guest -> Redirect to /admin/login
        session()->remove('user');
        session()->remove(AdminAuthService::SESSION_KEY);
        $guestResult = $filter->before($request);
        $this->assertInstanceOf(RedirectResponse::class, $guestResult);
        $this->assertStringContainsString('/admin/login', $guestResult->getHeaderLine('Location'));

        // 2. Logged-in buyer -> Redirect to /admin/login (no longer 403)
        session()->set('user', [
            'id'    => 10,
            'name'  => 'Buyer',
            'email' => 'buyer@example.com',
            'role'  => UserModel::ROLE_BUYER,
        ]);
        $buyerResult = $filter->before($request);
        $this->assertInstanceOf(RedirectResponse::class, $buyerResult);
        $this->assertStringContainsString('/admin/login', $buyerResult->getHeaderLine('Location'));

        // 3. Even a forged user.role=admin session must NOT bypass AdminFilter
        session()->set('user', [
            'id'    => 11,
            'name'  => 'Forged',
            'email' => 'forged@example.com',
            'role'  => 'admin',
        ]);
        $forgedResult = $filter->before($request);
        $this->assertInstanceOf(RedirectResponse::class, $forgedResult);
        $this->assertStringContainsString('/admin/login', $forgedResult->getHeaderLine('Location'));

        // 4. Valid admin session -> null (allowed)
        session()->remove('user');
        $now = time();
        session()->set(AdminAuthService::SESSION_KEY, [
            'id'            => $adminId,
            'username'      => 'ops_admin',
            'name'          => 'Ops Admin',
            'logged_in_at'  => $now,
            'last_activity' => $now,
        ]);
        $adminResult = $filter->before($request);
        $this->assertNull($adminResult);

        session()->remove(AdminAuthService::SESSION_KEY);
    }

    public function testAdminViewsRenderCleanlyWithRealStructures(): void
    {
        $stats = [
            'totalProducts'         => 16,
            'availableItems'        => 12,
            'bookedItems'           => 1,
            'soldItems'             => 3,
            'awaitingPaymentOrders' => 1,
            'needShippingOrders'    => 2,
            'completedOrders'       => 5,
            'needsRefundOrders'     => 0,
            'actionOrdersTotal'     => 2,
            'totalCategories'       => 4,
        ];

        $overviewHtml = view('admin/overview', [
            'title'               => 'Admin Overview',
            'activeAdminNav'      => 'overview',
            'stats'               => $stats,
            'ordersNeedingAction' => [],
            'needsRefundOrders'   => [],
        ]);
        $this->assertStringContainsString('Available Items', $overviewHtml);
        $this->assertStringContainsString('Awaiting Payment', $overviewHtml);
        $this->assertStringContainsString('Need Shipping', $overviewHtml);
        $this->assertStringNotContainsString('Awaiting Verify', $overviewHtml);
        $this->assertStringContainsString('Latest Orders Needing Action', $overviewHtml);

        $productsHtml = view('admin/products', [
            'title'          => 'Admin Products',
            'activeAdminNav' => 'products',
            'stats'          => $stats,
            'items'          => [[
                'id'               => 1,
                'sku'              => 'PT-0001',
                'slug'             => 'plaid-shacket',
                'name'             => 'Deconstructed Plaid Shacket',
                'category_name'    => 'Men',
                'style'            => 'oversize',
                'garment_type'     => 'Outerwear & Shackets',
                'size'             => 'L',
                'price'            => 340000,
                'measure_chest_cm' => 62,
                'measure_length_cm'=> 74,
                'condition_grade'  => 'great',
                'image_front'      => 'assets/images/placeholder-item.svg',
                'image_hover'      => 'assets/images/placeholder-item.svg',
                'status'           => 'available',
            ]],
            'pager'          => new class {
                public function getPageCount(): int
                {
                    return 1;
                }
                public function getCurrentPage(): int
                {
                    return 1;
                }
                public function links(): string
                {
                    return '';
                }
            },
            'categories'       => [['id' => 1, 'name' => 'Women', 'slug' => 'women', 'total_items' => 1, 'available_count' => 1, 'booked_count' => 0, 'sold_count' => 0]],
            'allCounts'        => ['total' => 1, 'available' => 1, 'booked' => 0, 'sold' => 0],
            'activeCategory'   => null,
            'categoryRulesMap' => \App\Models\ItemModel::buildCategoryRulesMap([['id' => 1, 'name' => 'Women', 'slug' => 'women']]),
            'orderedItemIds'   => [],
            'suggestedSku'     => 'PT-0017',
            'filters'          => ['q' => '', 'status' => 'all', 'category' => 'all', 'sort' => 'newest', 'page' => 1],
        ]);
        $this->assertStringContainsString('Deconstructed Plaid Shacket', $productsHtml);
        $this->assertStringContainsString('PT-0017', $productsHtml);
        $this->assertStringNotContainsString('styling_tips', $productsHtml);

        $ordersHtml = view('admin/orders', [
            'title'          => 'Admin Orders',
            'activeAdminNav' => 'orders',
            'stats'          => $stats,
            'orders'         => [],
            'statusFilter'   => 'all',
            'couriers'       => OrderService::COURIERS,
        ]);
        $this->assertStringContainsString('Orders Fulfillment', $ordersHtml);
        $this->assertStringContainsString('Payment Details', $ordersHtml);
        $this->assertStringNotContainsString('Confirm Verification Valid', $ordersHtml);
        $this->assertStringNotContainsString('Reject &amp; Release Items', $ordersHtml);

        $catsHtml = view('admin/categories', [
            'title'          => 'Admin Categories',
            'activeAdminNav' => 'categories',
            'stats'          => $stats,
            'categories'     => [['id' => 1, 'name' => 'Women', 'slug' => 'women', 'total_items' => 5]],
        ]);
        $this->assertStringContainsString('Categories Management', $catsHtml);
        $this->assertStringContainsString('5 item(s)', $catsHtml);
    }
}
