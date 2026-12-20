<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminModel;
use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use App\Services\ReportService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AdminReportsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private function createAdminSession(string $username = 'report_admin'): array
    {
        $id = (int) model(AdminModel::class)->insert([
            'username'        => $username,
            'name'            => 'Report Admin',
            'password_hash'   => password_hash('StrongReportPass123!', PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
        ], true);

        $now = time();

        return [
            AdminAuthService::SESSION_KEY => [
                'id'            => $id,
                'username'      => $username,
                'name'          => 'Report Admin',
                'logged_in_at'  => $now,
                'last_activity' => $now,
            ],
        ];
    }

    private function createBuyer(string $name, string $email): array
    {
        $id = (int) model(UserModel::class)->insert([
            'google_id' => null,
            'name'      => $name,
            'email'     => $email,
            'role'      => UserModel::ROLE_BUYER,
        ], true);

        return model(UserModel::class)->find($id);
    }

    private function createOrderWithItem(
        int $userId,
        int $itemId,
        string $orderNumber,
        string $status,
        int $subtotal,
        int $shipping,
        string $createdAt,
        ?string $confirmedAt = null,
        ?string $paidAt = null,
        ?string $paymentType = 'qris',
        string $recipientName = 'Penerima Test',
        ?string $courier = null,
        ?string $tracking = null
    ): int {
        $item = model(ItemModel::class)->find($itemId);

        $orderId = (int) model(OrderModel::class)->insert([
            'order_number'       => $orderNumber,
            'user_id'            => $userId,
            'status'             => $status,
            'recipient_name'     => $recipientName,
            'recipient_phone'    => '081234567890',
            'address'            => 'Jl. Sudirman No. 1',
            'province'           => 'DKI Jakarta',
            'city'               => 'Jakarta Selatan',
            'postal_code'        => '12190',
            'subtotal'           => $subtotal,
            'shipping_fee'       => $shipping,
            'discount'           => 0,
            'total'              => $subtotal + $shipping,
            'payment_type'       => $paymentType,
            'payment_method'     => $paymentType,
            'payment_proof_path' => 'proofs/should-never-export.jpg',
            'snap_token'         => 'secret-snap-token-never-export',
            'paid_at'            => $paidAt,
            'confirmed_at'       => $confirmedAt,
            'courier'            => $courier,
            'tracking_number'    => $tracking,
            'expires_at'         => $createdAt,
        ], true);

        // Force exact timestamps (bypass model auto-timestamps)
        \Config\Database::connect()->table('orders')->where('id', $orderId)->update([
            'created_at'   => $createdAt,
            'updated_at'   => $createdAt,
            'confirmed_at' => $confirmedAt,
            'paid_at'      => $paidAt,
        ]);

        model(OrderItemModel::class)->insert([
            'order_id'  => $orderId,
            'item_id'   => $itemId,
            'item_name' => $item['name'] ?? 'Item Test',
            'price'     => $subtotal,
        ]);

        return $orderId;
    }

    public function testReportServiceRevenueBoundariesComparisonAndBreakdowns(): void
    {
        $db    = \Config\Database::connect();
        $buyer = $this->createBuyer('Nadia Buyer', 'nadia@example.com');
        $items = model(ItemModel::class)->orderBy('id', 'ASC')->findAll(6);
        $now   = new DateTimeImmutable('2026-12-20 15:00:00', new DateTimeZone('Asia/Jakarta'));

        // Current period (7d: 2026-12-14 00:00:00 .. 2026-12-20 23:59:59)
        // 1. Inclusive start boundary (paid: completed)
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[0]['id'],
            'PKT-RPT-001',
            OrderModel::STATUS_COMPLETED,
            200000,
            18000,
            '2026-12-10 10:00:00', // created earlier, confirmed INSIDE range!
            '2026-12-14 00:00:00',
            '2026-12-14 00:00:00',
            'qris'
        );
        // 2. Inclusive end boundary (paid: shipped)
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[1]['id'],
            'PKT-RPT-002',
            OrderModel::STATUS_SHIPPED,
            100000,
            18000,
            '2026-12-20 23:59:59',
            '2026-12-20 23:59:59',
            '2026-12-20 23:59:59',
            'bank_transfer'
        );
        // 3. Excluded from revenue: awaiting_payment
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[2]['id'],
            'PKT-RPT-003',
            OrderModel::STATUS_AWAITING_PAYMENT,
            500000,
            18000,
            '2026-12-18 12:00:00',
            null,
            null,
            null
        );
        // 4. Excluded from revenue: cancelled & expired
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[3]['id'],
            'PKT-RPT-004',
            OrderModel::STATUS_CANCELLED,
            300000,
            18000,
            '2026-12-19 09:00:00'
        );
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[4]['id'],
            'PKT-RPT-005',
            OrderModel::STATUS_EXPIRED,
            150000,
            18000,
            '2026-12-19 10:00:00'
        );

        // Previous period (2026-12-07 .. 2026-12-13): 1 paid order = 168000 (right before start boundary)
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $items[5]['id'],
            'PKT-RPT-PREV',
            OrderModel::STATUS_ORDER_CREATED,
            150000,
            18000,
            '2026-12-13 23:59:59',
            '2026-12-13 23:59:59',
            '2026-12-13 23:59:59',
            'gopay'
        );

        $svc     = new ReportService($db, $now);
        $filters = $svc->parseFilters(['preset' => '7d']);
        $summary = $svc->getSummary($filters);

        $this->assertSame('2026-12-14', $filters['start']);
        $this->assertSame('2026-12-20', $filters['end']);
        $this->assertSame('day', $filters['granularity']);

        $cur = $summary['current'];
        $this->assertSame(5, $cur['total_orders']);
        $this->assertSame(2, $cur['paid_orders']);
        $this->assertSame(336000, $cur['revenue']); // 218000 + 118000 only!
        $this->assertSame(168000, $cur['avg_order_value']);
        $this->assertSame(2, $cur['items_sold']);
        $this->assertSame(1, $cur['awaiting_payment']);
        $this->assertSame(2, $cur['cancelled_expired']);

        // Previous revenue = 168000 -> +100.0%
        $this->assertSame(100.0, $summary['deltas']['revenue']);
        // Previous awaiting_payment = 0 -> delta hidden (null)
        $this->assertNull($summary['deltas']['awaiting_payment']);

        // Breakdowns
        $breakdowns = $svc->getBreakdowns($filters);
        $this->assertNotEmpty($breakdowns['categories']);
        $this->assertNotEmpty($breakdowns['styles']);
        $this->assertSame(2, array_sum(array_column($breakdowns['categories'], 'units')));
        $this->assertSame(2, array_sum(array_column($breakdowns['styles'], 'units')));
        $this->assertSame(5, array_sum(array_column($breakdowns['statuses'], 'count')));
        $this->assertNotEmpty($breakdowns['payment_methods']);

        // Trend > 92 days switches to weekly grouping
        $longFilters = $svc->parseFilters([
            'preset' => 'custom',
            'start'  => '2026-08-01',
            'end'    => '2026-12-20',
        ]);
        $this->assertSame('week', $longFilters['granularity']);
        $longTrend = $svc->getTrend($longFilters);
        $this->assertSame('week', $longTrend['granularity']);
        $this->assertTrue($longTrend['has_data']);
    }

    public function testInvalidDateRangesAndFilteringAndPagination(): void
    {
        $db    = \Config\Database::connect();
        $buyer = $this->createBuyer('Filter Buyer', 'filter@example.com');
        $items = model(ItemModel::class)->orderBy('id', 'ASC')->findAll(3);
        $now   = new DateTimeImmutable('2026-12-20 12:00:00', new DateTimeZone('Asia/Jakarta'));
        $svc   = new ReportService($db, $now);

        // end < start
        $badOrder = $svc->parseFilters(['preset' => 'custom', 'start' => '2026-12-20', 'end' => '2026-12-10']);
        $this->assertFalse($badOrder['is_valid']);
        $this->assertNotEmpty($badOrder['error']);

        // > 366 days
        $tooLong = $svc->parseFilters(['preset' => 'custom', 'start' => '2025-01-01', 'end' => '2026-12-20']);
        $this->assertFalse($tooLong['is_valid']);
        $this->assertStringContainsString('366', (string) $tooLong['error']);

        // Seed 25 orders to verify pagination (20 per page) and totals across ALL 25
        for ($i = 1; $i <= 25; $i++) {
            $day = str_pad((string) min(20, max(1, $i)), 2, '0', STR_PAD_LEFT);
            $this->createOrderWithItem(
                (int) $buyer['id'],
                (int) $items[$i % 3]['id'],
                sprintf('PKT-PAG-%03d', $i),
                $i % 2 === 0 ? OrderModel::STATUS_COMPLETED : OrderModel::STATUS_CANCELLED,
                100000 + ($i * 1000),
                18000,
                "2026-12-{$day} 10:00:00",
                $i % 2 === 0 ? "2026-12-{$day} 10:05:00" : null
            );
        }

        $page1 = $svc->getOrdersPage($svc->parseFilters(['preset' => 'this_month', 'page' => 1, 'sort' => 'total_desc']), 20);
        $this->assertSame(25, $page1['total_rows']);
        $this->assertSame(2, $page1['total_pages']);
        $this->assertCount(20, $page1['rows']);
        $this->assertGreaterThanOrEqual($page1['rows'][1]['total'], $page1['rows'][0]['total']);

        $page2 = $svc->getOrdersPage($svc->parseFilters(['preset' => 'this_month', 'page' => 2]), 20);
        $this->assertCount(5, $page2['rows']);
        $this->assertSame(25, $page2['totals']['order_count']);

        // Filter by status & category & search
        $catId     = (int) model(ItemModel::class)->find((int) $items[0]['id'])['category_id'];
        $filtered  = $svc->parseFilters([
            'preset'      => 'this_month',
            'status'      => ['completed'],
            'category_id' => $catId,
            'q'           => 'PKT-PAG-',
        ]);
        $filteredPage = $svc->getOrdersPage($filtered, 20);
        $this->assertGreaterThan(0, $filteredPage['total_rows']);
        foreach ($filteredPage['rows'] as $r) {
            $this->assertSame(OrderModel::STATUS_COMPLETED, $r['status']);
        }
    }

    public function testCsvExportHasBomSemicolonFormulaGuardAndNoSecrets(): void
    {
        $adminSession = $this->createAdminSession('csv_admin');
        $buyer        = $this->createBuyer('=SUM(1,2) Evil', 'evil@example.com');
        $item         = model(ItemModel::class)->first();

        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $item['id'],
            'PKT-CSV-001',
            OrderModel::STATUS_SHIPPED,
            250000,
            18000,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s'),
            'qris',
            '@HYPERLINK("http://evil")',
            'J&T Express',
            '+62RESI123'
        );

        $res = $this->withSession($adminSession)
            ->get('/admin/reports/export?preset=7d&q=PKT-CSV-001');
        $res->assertStatus(200);
        $this->assertStringContainsString('text/csv', $res->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('laporan-pesanan-', $res->response()->getHeaderLine('Content-Disposition'));

        $body = $res->response()->getBody();
        // Starts with UTF-8 BOM
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        // Uses semicolon delimiter
        $this->assertStringContainsString('order_number;tanggal;pembeli;email;', $body);
        // Formula injection cells are prefixed with apostrophe
        $this->assertStringContainsString("'=SUM(1,2) Evil", $body);
        $this->assertStringContainsString("'@HYPERLINK", $body);
        $this->assertStringContainsString("'+62RESI123", $body);
        // Secrets and proof paths never appear
        $this->assertStringNotContainsString('should-never-export.jpg', $body);
        $this->assertStringNotContainsString('secret-snap-token-never-export', $body);
    }

    public function testReportRoutesRequireAdminAndOverviewShowsThisMonthCard(): void
    {
        $buyer = $this->createBuyer('Normal Buyer', 'normal-rpt@example.com');
        $buyerSession = [
            'user' => [
                'id'    => (int) $buyer['id'],
                'name'  => $buyer['name'],
                'email' => $buyer['email'],
                'role'  => UserModel::ROLE_BUYER,
            ],
        ];

        // Guest blocked on all 3 routes
        $this->get('/admin/reports')->assertRedirectTo('/admin/login');
        $this->get('/admin/reports/data')->assertRedirectTo('/admin/login');
        $this->get('/admin/reports/export')->assertRedirectTo('/admin/login');

        // Buyer blocked on all 3 routes (and AJAX gets 401)
        $this->withSession($buyerSession)->get('/admin/reports')->assertRedirectTo('/admin/login');
        $this->withSession($buyerSession)->withHeaders(['Accept' => 'application/json'])->get('/admin/reports/data')->assertStatus(401);
        $this->withSession($buyerSession)->withHeaders(['Accept' => 'text/html'])->get('/admin/reports/export')->assertRedirectTo('/admin/login');

        // Admin can access page, JSON data, and Overview "Bulan Ini" card
        $adminSession = $this->createAdminSession('view_admin');
        $item         = model(ItemModel::class)->first();
        $this->createOrderWithItem(
            (int) $buyer['id'],
            (int) $item['id'],
            'PKT-OVW-001',
            OrderModel::STATUS_ORDER_CREATED,
            185000,
            18000,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s'),
            'qris'
        );

        $page = $this->withSession($adminSession)->get('/admin/reports');
        $page->assertStatus(200);
        $this->assertStringContainsString('Laporan Pesanan', $page->getBody());
        $this->assertStringContainsString('chart.js@4.4.7', $page->getBody());
        $this->assertStringContainsString('sha384-vsrfeLOOY6KuIYKDlmVH5UiBmgIdB1oEf7p01YgWHuqmOHfZr374+odEv96n9tNC', $page->getBody());
        $this->assertStringContainsString('Rp 203.000', $page->getBody());

        $dataRes = $this->withSession($adminSession)->get('/admin/reports/data?preset=this_month');
        $dataRes->assertStatus(200);
        $json = json_decode($dataRes->getJSON(), true);
        $this->assertTrue($json['ok']);
        $this->assertSame(203000, $json['summary']['current']['revenue']);

        $overview = $this->withSession($adminSession)->get('/admin');
        $overview->assertStatus(200);
        $this->assertStringContainsString('Bulan Ini', $overview->getBody());
        $this->assertStringContainsString('Rp 203.000', $overview->getBody());
        $this->assertStringContainsString('admin/reports?preset=this_month', $overview->getBody());
    }
}
