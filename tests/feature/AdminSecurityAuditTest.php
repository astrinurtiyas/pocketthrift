<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminModel;
use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AdminSecurityAuditTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private function createAdminSession(): array
    {
        $id = (int) model(AdminModel::class)->insert([
            'username'        => 'audit_admin',
            'name'            => 'Audit Admin',
            'password_hash'   => password_hash('AuditStrongPass123!', PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
        ], true);

        $now = time();

        return [
            AdminAuthService::SESSION_KEY => [
                'id'            => $id,
                'username'      => 'audit_admin',
                'name'          => 'Audit Admin',
                'logged_in_at'  => $now,
                'last_activity' => $now,
            ],
        ];
    }

    public function testEveryProtectedAdminRouteBlocksGuestAndBuyerAndAllowsAdmin(): void
    {
        $buyerId = (int) model(UserModel::class)->insert([
            'google_id' => null,
            'name'      => 'Audit Buyer',
            'email'     => 'audit-buyer@example.com',
            'role'      => UserModel::ROLE_BUYER,
        ], true);

        $item = model(ItemModel::class)->where('status', ItemModel::STATUS_AVAILABLE)->first();
        $cat  = model(CategoryModel::class)->first();

        $orderId = (int) model(OrderModel::class)->insert([
            'order_number'    => 'PKT-AUDIT-0001',
            'user_id'         => $buyerId,
            'status'          => OrderModel::STATUS_ORDER_CREATED,
            'recipient_name'  => 'Audit Buyer',
            'recipient_phone' => '081234567890',
            'address'         => 'Jl. Audit 1',
            'province'        => 'DKI Jakarta',
            'city'            => 'Jakarta Selatan',
            'postal_code'     => '12190',
            'subtotal'        => 100000,
            'shipping_fee'    => 18000,
            'total'           => 118000,
            'expires_at'      => date('Y-m-d H:i:s', time() + 900),
        ], true);

        $getRoutes = [
            '/admin',
            '/admin/account',
            '/admin/reports',
            '/admin/reports/data',
            '/admin/reports/export',
            '/admin/products',
            '/admin/products/' . (int) $item['id'] . '/json',
            '/admin/orders',
            '/admin/orders/PKT-AUDIT-0001/proof',
            '/admin/categories',
        ];

        $postRoutes = [
            '/admin/account/password',
            '/admin/products',
            '/admin/products/' . (int) $item['id'] . '/update',
            '/admin/products/' . (int) $item['id'] . '/delete',
            '/admin/orders/' . $orderId . '/ship',
            '/admin/orders/' . $orderId . '/complete',
            '/admin/categories',
            '/admin/categories/' . (int) $cat['id'] . '/update',
            '/admin/categories/' . (int) $cat['id'] . '/delete',
            '/admin/logout',
        ];

        $buyerSession = [
            'user' => [
                'id'    => $buyerId,
                'name'  => 'Audit Buyer',
                'email' => 'audit-buyer@example.com',
                'role'  => UserModel::ROLE_BUYER,
            ],
        ];

        // 1. Guests & logged-in buyers redirected to /admin/login on every protected GET & POST route
        foreach ($getRoutes as $uri) {
            $g = $this->withHeaders(['Accept' => 'text/html'])->get($uri);
            $g->assertRedirectTo('/admin/login');

            $b = $this->withSession($buyerSession)->withHeaders(['Accept' => 'text/html'])->get($uri);
            $b->assertRedirectTo('/admin/login');
        }

        foreach ($postRoutes as $uri) {
            $g = $this->withHeaders(['Accept' => 'text/html'])->post($uri, [csrf_token() => csrf_hash()]);
            $g->assertRedirectTo('/admin/login');

            $b = $this->withSession($buyerSession)->withHeaders(['Accept' => 'text/html'])->post($uri, [csrf_token() => csrf_hash()]);
            $b->assertRedirectTo('/admin/login');
        }

        // 2. Admin can access all HTML GET pages with Cache-Control: no-store and dark sidebar contrast
        $adminSession = $this->createAdminSession();
        foreach (['/admin', '/admin/account', '/admin/reports', '/admin/products', '/admin/orders', '/admin/categories'] as $uri) {
            $res = $this->withSession($adminSession)->get($uri);
            $res->assertStatus(200);
            $this->assertStringContainsString('no-store', $res->response()->getHeaderLine('Cache-Control'), "Missing no-store on {$uri}");
            $html = $res->response()->getBody();
            $this->assertStringContainsString('bg-charcoal text-white', $html, "Missing dark sidebar classes on {$uri}");
            $this->assertStringContainsString('background-color: #141414; color: #FFFFFF;', $html);
        }

        // 3. Session cookie security configuration
        $cookieCfg = config('Cookie');
        $this->assertTrue($cookieCfg->httponly);
        $this->assertSame('Lax', $cookieCfg->samesite);
    }
}
