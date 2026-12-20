<?php

namespace App\Services;

use App\Models\ItemModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Aggregated Order Report Service (Phase A2).
 *
 * REPORT DEFINITIONS (single source of truth for KPIs, charts, breakdowns, table & CSV):
 * - Timezone: All date boundaries and groupings are evaluated in Asia/Jakarta.
 * - Paid orders: orders with status IN ('order_created', 'shipped', 'completed').
 * - Revenue: SUM(orders.total) of paid orders only (integer Rupiah, displayed as "Rp 185.000").
 * - Excluded from revenue: 'awaiting_payment', 'cancelled', and 'expired' (tracked in separate counters).
 * - Consistent report date field: COALESCE(orders.confirmed_at, orders.paid_at, orders.created_at)
 *   is used across ALL report numbers (KPIs, trend, breakdowns, table filter/sort, and CSV export).
 *   Unpaid/cancelled/expired orders have NULL confirmed_at/paid_at, so they naturally use created_at.
 * - Items sold: COUNT(order_items.id) belonging to paid orders. Because every item is 1-of-1,
 *   there is no best-seller item ranking; breakdowns rank categories and styles instead.
 * - CSV delimiter: semicolon (;) with UTF-8 BOM for Indonesian Excel compatibility.
 */
class ReportService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const PAID_STATUSES = [
        OrderModel::STATUS_ORDER_CREATED,
        OrderModel::STATUS_SHIPPED,
        OrderModel::STATUS_COMPLETED,
    ];

    public const ALL_STATUSES = [
        OrderModel::STATUS_AWAITING_PAYMENT,
        OrderModel::STATUS_ORDER_CREATED,
        OrderModel::STATUS_SHIPPED,
        OrderModel::STATUS_COMPLETED,
        OrderModel::STATUS_CANCELLED,
        OrderModel::STATUS_EXPIRED,
    ];

    public const PRESETS = [
        'today'      => 'Hari ini',
        '7d'         => '7 hari terakhir',
        '30d'        => '30 hari terakhir',
        'this_month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
        'custom'     => 'Kustom',
    ];

    public const SORTS = [
        'date_desc',
        'date_asc',
        'total_desc',
        'total_asc',
    ];

    public const MAX_RANGE_DAYS = 366;

    /**
     * Single canonical SQL expression for the order report timestamp.
     */
    public const REPORT_DATE_EXPR = 'COALESCE(orders.confirmed_at, orders.paid_at, orders.created_at)';

    private BaseConnection $db;
    private DateTimeZone $tz;
    private ?DateTimeImmutable $nowOverride;

    public function __construct(?BaseConnection $db = null, ?DateTimeImmutable $nowOverride = null)
    {
        $this->db          = $db ?? \Config\Database::connect();
        $this->tz          = new DateTimeZone(self::TIMEZONE);
        $this->nowOverride = $nowOverride ? $nowOverride->setTimezone($this->tz) : null;
    }

    /**
     * Parse, validate, and whitelist incoming query-string filters.
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, mixed>
     */
    public function parseFilters(array $raw): array
    {
        $today = ($this->nowOverride ?? new DateTimeImmutable('now', $this->tz))->setTime(0, 0, 0);

        $presetRaw = strtolower(trim((string) ($raw['preset'] ?? '30d')));
        $preset    = array_key_exists($presetRaw, self::PRESETS) ? $presetRaw : '30d';

        $rawStart = trim((string) ($raw['start'] ?? ''));
        $rawEnd   = trim((string) ($raw['end'] ?? ''));

        $errorMessage = null;
        $isValid      = true;

        // If user provided explicit start/end without preset, treat as custom
        if (! isset($raw['preset']) && ($rawStart !== '' || $rawEnd !== '')) {
            $preset = 'custom';
        }

        switch ($preset) {
            case 'today':
                $startDt = $today;
                $endDt   = $today;
                break;

            case '7d':
                $startDt = $today->sub(new DateInterval('P6D'));
                $endDt   = $today;
                break;

            case 'this_month':
                $startDt = $today->modify('first day of this month');
                $endDt   = $today;
                break;

            case 'last_month':
                $startDt = $today->modify('first day of last month');
                $endDt   = $today->modify('last day of last month');
                break;

            case 'custom':
                $startDt = $this->parseDateStrict($rawStart);
                $endDt   = $this->parseDateStrict($rawEnd);

                if ($startDt === null || $endDt === null) {
                    $isValid      = false;
                    $errorMessage = 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD (menampilkan 30 hari terakhir).';
                    $preset       = '30d';
                    $startDt      = $today->sub(new DateInterval('P29D'));
                    $endDt        = $today;
                } elseif ($endDt < $startDt) {
                    $isValid      = false;
                    $errorMessage = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai (menampilkan 30 hari terakhir).';
                    $preset       = '30d';
                    $startDt      = $today->sub(new DateInterval('P29D'));
                    $endDt        = $today;
                } else {
                    $days = (int) $startDt->diff($endDt)->days + 1;
                    if ($days > self::MAX_RANGE_DAYS) {
                        $isValid      = false;
                        $errorMessage = 'Rentang tanggal maksimal 366 hari (menampilkan 30 hari terakhir).';
                        $preset       = '30d';
                        $startDt      = $today->sub(new DateInterval('P29D'));
                        $endDt        = $today;
                    }
                }
                break;

            case '30d':
            default:
                $preset  = '30d';
                $startDt = $today->sub(new DateInterval('P29D'));
                $endDt   = $today;
                break;
        }

        $days      = (int) $startDt->diff($endDt)->days + 1;
        $prevEndDt = $startDt->sub(new DateInterval('P1D'));
        $prevStart = $prevEndDt->sub(new DateInterval('P' . max(0, $days - 1) . 'D'));

        // Status multi-select (whitelisted)
        $rawStatuses = $raw['status'] ?? $raw['statuses'] ?? [];
        if (is_string($rawStatuses)) {
            $rawStatuses = $rawStatuses === '' ? [] : explode(',', $rawStatuses);
        }
        $statuses = [];
        if (is_array($rawStatuses)) {
            foreach ($rawStatuses as $st) {
                $val = strtolower(trim((string) $st));
                if (in_array($val, self::ALL_STATUSES, true) && ! in_array($val, $statuses, true)) {
                    $statuses[] = $val;
                }
            }
        }

        $categoryId = (int) ($raw['category_id'] ?? $raw['category'] ?? 0);
        if ($categoryId < 0) {
            $categoryId = 0;
        }

        $q = trim((string) ($raw['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $sortRaw = strtolower(trim((string) ($raw['sort'] ?? 'date_desc')));
        $sort    = in_array($sortRaw, self::SORTS, true) ? $sortRaw : 'date_desc';

        $page = max(1, (int) ($raw['page'] ?? 1));

        return [
            'preset'        => $preset,
            'start'         => $startDt->format('Y-m-d'),
            'end'           => $endDt->format('Y-m-d'),
            'start_dt'      => $startDt->format('Y-m-d 00:00:00'),
            'end_dt'        => $endDt->format('Y-m-d 23:59:59'),
            'days'          => $days,
            'prev_start'    => $prevStart->format('Y-m-d'),
            'prev_end'      => $prevEndDt->format('Y-m-d'),
            'prev_start_dt' => $prevStart->format('Y-m-d 00:00:00'),
            'prev_end_dt'   => $prevEndDt->format('Y-m-d 23:59:59'),
            'granularity'   => $days > 92 ? 'week' : 'day',
            'statuses'      => $statuses,
            'category_id'   => $categoryId,
            'q'             => $q,
            'sort'          => $sort,
            'page'          => $page,
            'is_valid'      => $isValid,
            'error'         => $errorMessage,
        ];
    }

    /**
     * Build bookmarkable query-string array from normalized filters.
     *
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    public function buildQueryParams(array $filters, array $overrides = []): array
    {
        $params = [
            'preset' => $filters['preset'],
        ];

        if ($filters['preset'] === 'custom') {
            $params['start'] = $filters['start'];
            $params['end']   = $filters['end'];
        }

        if (! empty($filters['statuses'])) {
            $params['status'] = $filters['statuses'];
        }

        if (! empty($filters['category_id'])) {
            $params['category_id'] = (int) $filters['category_id'];
        }

        if (($filters['q'] ?? '') !== '') {
            $params['q'] = $filters['q'];
        }

        if (($filters['sort'] ?? 'date_desc') !== 'date_desc') {
            $params['sort'] = $filters['sort'];
        }

        foreach ($overrides as $k => $v) {
            if ($v === null || $v === '' || $v === []) {
                unset($params[$k]);
            } else {
                $params[$k] = $v;
            }
        }

        return $params;
    }

    /**
     * Return KPI summary with percentage comparison vs previous period of identical length.
     *
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getSummary(array $filters): array
    {
        $current  = $this->aggregateMetrics($filters, $filters['start_dt'], $filters['end_dt']);
        $previous = $this->aggregateMetrics($filters, $filters['prev_start_dt'], $filters['prev_end_dt']);

        return [
            'current'  => $current,
            'previous' => $previous,
            'deltas'   => [
                'total_orders'      => $this->percentChange($current['total_orders'], $previous['total_orders']),
                'revenue'           => $this->percentChange($current['revenue'], $previous['revenue']),
                'avg_order_value'   => $this->percentChange($current['avg_order_value'], $previous['avg_order_value']),
                'items_sold'        => $this->percentChange($current['items_sold'], $previous['items_sold']),
                'awaiting_payment'  => $this->percentChange($current['awaiting_payment'], $previous['awaiting_payment']),
                'cancelled_expired' => $this->percentChange($current['cancelled_expired'], $previous['cancelled_expired']),
            ],
        ];
    }

    /**
     * Compact "Bulan ini" summary for the /admin Overview card.
     *
     * @return array{revenue: int, paid_orders: int, start: string, end: string}
     */
    public function getMonthToDateSummary(): array
    {
        $filters = $this->parseFilters(['preset' => 'this_month']);
        $metrics = $this->aggregateMetrics($filters, $filters['start_dt'], $filters['end_dt']);

        return [
            'revenue'     => $metrics['revenue'],
            'paid_orders' => $metrics['paid_orders'],
            'start'       => $filters['start'],
            'end'         => $filters['end'],
        ];
    }

    /**
     * Daily (or weekly when range > 92 days) revenue & order count trend series.
     *
     * @param array<string, mixed> $filters
     *
     * @return array{granularity: string, labels: list<string>, bucket_keys: list<string>, revenue: list<int>, orders: list<int>, has_data: bool}
     */
    public function getTrend(array $filters): array
    {
        $granularity = $filters['granularity'] === 'week' ? 'week' : 'day';
        $ref         = self::REPORT_DATE_EXPR;

        $bucketExpr = $granularity === 'week'
            ? "DATE_FORMAT(DATE_SUB(DATE({$ref}), INTERVAL WEEKDAY({$ref}) DAY), '%Y-%m-%d')"
            : "DATE_FORMAT({$ref}, '%Y-%m-%d')";

        $paidList = $this->paidStatusSqlList();

        $builder = $this->db->table('orders')
            ->select("
                {$bucketExpr} AS bucket,
                COUNT(DISTINCT orders.id) AS order_count,
                COALESCE(SUM(CASE WHEN orders.status IN ({$paidList}) THEN orders.total ELSE 0 END), 0) AS revenue
            ", false);

        $this->applyBaseConditions($builder, $filters, $filters['start_dt'], $filters['end_dt']);

        $rows = $builder
            ->groupBy('bucket', false)
            ->orderBy('bucket', 'ASC', false)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['bucket']] = [
                'revenue' => (int) $row['revenue'],
                'orders'  => (int) $row['order_count'],
            ];
        }

        // Fill continuous calendar buckets (days or ISO weeks starting Monday)
        $startDt = new DateTimeImmutable($filters['start'], $this->tz);
        $endDt   = new DateTimeImmutable($filters['end'], $this->tz);

        $labels     = [];
        $bucketKeys = [];
        $revenue    = [];
        $orders     = [];
        $hasData    = false;

        if ($granularity === 'week') {
            $dow    = (int) $startDt->format('N'); // 1=Mon .. 7=Sun
            $cursor = $startDt->sub(new DateInterval('P' . ($dow - 1) . 'D'));

            while ($cursor <= $endDt) {
                $key      = $cursor->format('Y-m-d');
                $val      = $map[$key] ?? ['revenue' => 0, 'orders' => 0];
                $labels[] = $cursor->format('d M');
                $bucketKeys[] = $key;
                $revenue[]    = $val['revenue'];
                $orders[]     = $val['orders'];
                if ($val['revenue'] > 0 || $val['orders'] > 0) {
                    $hasData = true;
                }
                $cursor = $cursor->add(new DateInterval('P7D'));
            }
        } else {
            $cursor = $startDt;
            while ($cursor <= $endDt) {
                $key          = $cursor->format('Y-m-d');
                $val          = $map[$key] ?? ['revenue' => 0, 'orders' => 0];
                $labels[]     = $cursor->format('d M');
                $bucketKeys[] = $key;
                $revenue[]    = $val['revenue'];
                $orders[]     = $val['orders'];
                if ($val['revenue'] > 0 || $val['orders'] > 0) {
                    $hasData = true;
                }
                $cursor = $cursor->add(new DateInterval('P1D'));
            }
        }

        return [
            'granularity' => $granularity,
            'labels'      => $labels,
            'bucket_keys' => $bucketKeys,
            'revenue'     => $revenue,
            'orders'      => $orders,
            'has_data'    => $hasData,
        ];
    }

    /**
     * Breakdown tables: category, style (paid orders), status, and payment method (all matching orders).
     *
     * @param array<string, mixed> $filters
     *
     * @return array{categories: list<array>, styles: list<array>, statuses: list<array>, payment_methods: list<array>}
     */
    public function getBreakdowns(array $filters): array
    {
        $paidList = $this->paidStatusSqlList();

        // 1. Category breakdown (paid orders: unit count + sum of order_items.price)
        $catBuilder = $this->db->table('order_items')
            ->select("
                COALESCE(categories.name, 'Tanpa Kategori') AS label,
                COUNT(order_items.id) AS units,
                COALESCE(SUM(order_items.price), 0) AS revenue
            ", false)
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->join('items', 'items.id = order_items.item_id', 'left')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->whereIn('orders.status', self::PAID_STATUSES);

        $this->applyBaseConditions($catBuilder, $filters, $filters['start_dt'], $filters['end_dt'], false);

        $categories = $catBuilder
            ->groupBy('categories.id, categories.name', false)
            ->orderBy('revenue', 'DESC', false)
            ->orderBy('units', 'DESC', false)
            ->get()
            ->getResultArray();

        $catMax = 0;
        foreach ($categories as &$c) {
            $c['units']   = (int) $c['units'];
            $c['revenue'] = (int) $c['revenue'];
            $catMax       = max($catMax, $c['revenue']);
        }
        unset($c);
        foreach ($categories as &$c) {
            $c['pct'] = $catMax > 0 ? (int) round(($c['revenue'] / $catMax) * 100) : 0;
        }
        unset($c);

        // 2. Style breakdown (paid orders)
        $styleBuilder = $this->db->table('order_items')
            ->select("
                COALESCE(items.style, '') AS style_key,
                COUNT(order_items.id) AS units,
                COALESCE(SUM(order_items.price), 0) AS revenue
            ", false)
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->join('items', 'items.id = order_items.item_id', 'left')
            ->whereIn('orders.status', self::PAID_STATUSES);

        $this->applyBaseConditions($styleBuilder, $filters, $filters['start_dt'], $filters['end_dt'], false);

        $styleRows = $styleBuilder
            ->groupBy('items.style', false)
            ->orderBy('revenue', 'DESC', false)
            ->orderBy('units', 'DESC', false)
            ->get()
            ->getResultArray();

        $styles   = [];
        $styleMax = 0;
        foreach ($styleRows as $sr) {
            $key      = (string) ($sr['style_key'] ?? '');
            $rev      = (int) $sr['revenue'];
            $styleMax = max($styleMax, $rev);
            $styles[] = [
                'style_key' => $key,
                'label'     => $key !== '' ? ItemModel::styleLabel($key) : 'Lainnya',
                'units'     => (int) $sr['units'],
                'revenue'   => $rev,
                'pct'       => 0,
            ];
        }
        foreach ($styles as &$s) {
            $s['pct'] = $styleMax > 0 ? (int) round(($s['revenue'] / $styleMax) * 100) : 0;
        }
        unset($s);

        // 3. Orders by status
        $statusBuilder = $this->db->table('orders')
            ->select("
                orders.status,
                COUNT(orders.id) AS order_count,
                COALESCE(SUM(CASE WHEN orders.status IN ({$paidList}) THEN orders.total ELSE 0 END), 0) AS revenue
            ", false);

        $this->applyBaseConditions($statusBuilder, $filters, $filters['start_dt'], $filters['end_dt']);

        $statusRows = $statusBuilder
            ->groupBy('orders.status')
            ->orderBy('order_count', 'DESC', false)
            ->get()
            ->getResultArray();

        $totalOrd = 0;
        $statuses = [];
        foreach ($statusRows as $row) {
            $cnt      = (int) $row['order_count'];
            $totalOrd += $cnt;
            $stKey    = (string) $row['status'];
            $statuses[] = [
                'status'  => $stKey,
                'label'   => OrderModel::statusLabel($stKey),
                'count'   => $cnt,
                'revenue' => (int) $row['revenue'],
                'pct'     => 0,
            ];
        }
        foreach ($statuses as &$st) {
            $st['pct'] = $totalOrd > 0 ? (int) round(($st['count'] / $totalOrd) * 100) : 0;
        }
        unset($st);

        // 4. Orders by payment method (when data exists)
        $payBuilder = $this->db->table('orders')
            ->select("
                COALESCE(NULLIF(orders.payment_type, ''), NULLIF(orders.payment_method, ''), '') AS method_key,
                COUNT(orders.id) AS order_count,
                COALESCE(SUM(CASE WHEN orders.status IN ({$paidList}) THEN orders.total ELSE 0 END), 0) AS revenue
            ", false);

        $this->applyBaseConditions($payBuilder, $filters, $filters['start_dt'], $filters['end_dt']);

        $payRows = $payBuilder
            ->having('method_key !=', '')
            ->groupBy('method_key', false)
            ->orderBy('order_count', 'DESC', false)
            ->get()
            ->getResultArray();

        $payTotal       = 0;
        $paymentMethods = [];
        foreach ($payRows as $pr) {
            $key = trim((string) $pr['method_key']);
            if ($key === '') {
                continue;
            }
            $cnt      = (int) $pr['order_count'];
            $payTotal += $cnt;
            $paymentMethods[] = [
                'method_key' => $key,
                'label'      => OrderModel::paymentLabel($key, $key),
                'count'      => $cnt,
                'revenue'    => (int) $pr['revenue'],
                'pct'        => 0,
            ];
        }
        foreach ($paymentMethods as &$pm) {
            $pm['pct'] = $payTotal > 0 ? (int) round(($pm['count'] / $payTotal) * 100) : 0;
        }
        unset($pm);

        return [
            'categories'      => $categories,
            'styles'          => $styles,
            'statuses'        => $statuses,
            'payment_methods' => $paymentMethods,
        ];
    }

    /**
     * Paginated orders table (20 rows/page default) plus aggregate totals row for current filter.
     *
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array>, total_rows: int, page: int, per_page: int, total_pages: int, totals: array}
     */
    public function getOrdersPage(array $filters, int $perPage = 20): array
    {
        $ref = self::REPORT_DATE_EXPR;

        // Aggregate totals & count for the entire matching filter set
        $paidList     = $this->paidStatusSqlList();
        $totalBuilder = $this->db->table('orders')
            ->select("
                COUNT(orders.id) AS total_rows,
                COALESCE(SUM(orders.subtotal), 0) AS sum_subtotal,
                COALESCE(SUM(orders.shipping_fee), 0) AS sum_shipping,
                COALESCE(SUM(orders.total), 0) AS sum_total,
                COALESCE(SUM(CASE WHEN orders.status IN ({$paidList}) THEN orders.total ELSE 0 END), 0) AS paid_revenue
            ", false);

        $this->applyBaseConditions($totalBuilder, $filters, $filters['start_dt'], $filters['end_dt']);
        $totalRow  = $totalBuilder->get()->getRowArray() ?? [];
        $totalRows = (int) ($totalRow['total_rows'] ?? 0);

        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page       = min(max(1, (int) ($filters['page'] ?? 1)), $totalPages);
        $offset     = ($page - 1) * $perPage;

        $builder = $this->db->table('orders')
            ->select("
                orders.id,
                orders.order_number,
                orders.status,
                orders.recipient_name,
                orders.city,
                orders.province,
                orders.subtotal,
                orders.shipping_fee,
                orders.total,
                orders.payment_type,
                orders.payment_method,
                orders.courier,
                orders.tracking_number,
                orders.created_at,
                orders.paid_at,
                orders.confirmed_at,
                {$ref} AS report_date,
                users.name AS user_name,
                users.email AS user_email
            ", false)
            ->join('users', 'users.id = orders.user_id', 'left');

        $this->applyBaseConditions($builder, $filters, $filters['start_dt'], $filters['end_dt']);

        match ($filters['sort']) {
            'date_asc'   => $builder->orderBy($ref, 'ASC', false)->orderBy('orders.id', 'ASC'),
            'total_desc' => $builder->orderBy('orders.total', 'DESC')->orderBy('orders.id', 'DESC'),
            'total_asc'  => $builder->orderBy('orders.total', 'ASC')->orderBy('orders.id', 'ASC'),
            default      => $builder->orderBy($ref, 'DESC', false)->orderBy('orders.id', 'DESC'),
        };

        $rows = $builder->limit($perPage, $offset)->get()->getResultArray();

        // Fetch item summaries only for the current page (max 20 orders)
        if ($rows !== []) {
            $orderIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $itemRows = $this->db->table('order_items')
                ->select('order_items.order_id, order_items.item_name')
                ->whereIn('order_items.order_id', $orderIds)
                ->orderBy('order_items.id', 'ASC')
                ->get()
                ->getResultArray();

            $itemsByOrder = [];
            foreach ($itemRows as $ir) {
                $oid                  = (int) $ir['order_id'];
                $itemsByOrder[$oid][] = (string) $ir['item_name'];
            }

            foreach ($rows as &$row) {
                $row['item_names'] = $itemsByOrder[(int) $row['id']] ?? [];
            }
            unset($row);
        }

        return [
            'rows'        => $rows,
            'total_rows'  => $totalRows,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'totals'      => [
                'order_count'  => $totalRows,
                'sum_subtotal' => (int) ($totalRow['sum_subtotal'] ?? 0),
                'sum_shipping' => (int) ($totalRow['sum_shipping'] ?? 0),
                'sum_total'    => (int) ($totalRow['sum_total'] ?? 0),
                'paid_revenue' => (int) ($totalRow['paid_revenue'] ?? 0),
            ],
        ];
    }

    /**
     * Generate CSV string in chunked batches (used by controller stream and unit tests).
     * Format: UTF-8 with BOM, semicolon (;) delimiter for Indonesian Excel.
     *
     * @param array<string, mixed> $filters
     */
    public function buildCsvFilename(array $filters): string
    {
        $start = str_replace('-', '', (string) $filters['start']);
        $end   = str_replace('-', '', (string) $filters['end']);

        return sprintf('laporan-pesanan-%s-%s.csv', $start, $end);
    }

    /**
     * Stream CSV rows in chunks to the given output stream resource.
     *
     * @param array<string, mixed> $filters
     * @param resource             $stream
     */
    public function writeCsvToStream(array $filters, $stream, int $chunkSize = 500): void
    {
        // UTF-8 BOM so Microsoft Excel detects UTF-8 properly
        fwrite($stream, "\xEF\xBB\xBF");

        $headers = [
            'order_number',
            'tanggal',
            'pembeli',
            'email',
            'nama_penerima',
            'kota',
            'provinsi',
            'item',
            'kategori',
            'jumlah_item',
            'subtotal',
            'ongkir',
            'total',
            'metode_bayar',
            'status',
            'kurir',
            'nomor_resi',
        ];
        fputcsv($stream, $headers, ';', '"', '\\');

        $ref    = self::REPORT_DATE_EXPR;
        $offset = 0;

        while (true) {
            $builder = $this->db->table('orders')
                ->select("
                    orders.id,
                    orders.order_number,
                    {$ref} AS report_date,
                    users.name AS user_name,
                    users.email AS user_email,
                    orders.recipient_name,
                    orders.city,
                    orders.province,
                    orders.subtotal,
                    orders.shipping_fee,
                    orders.total,
                    orders.payment_type,
                    orders.payment_method,
                    orders.status,
                    orders.courier,
                    orders.tracking_number
                ", false)
                ->join('users', 'users.id = orders.user_id', 'left');

            $this->applyBaseConditions($builder, $filters, $filters['start_dt'], $filters['end_dt']);

            match ($filters['sort']) {
                'date_asc'   => $builder->orderBy($ref, 'ASC', false)->orderBy('orders.id', 'ASC'),
                'total_desc' => $builder->orderBy('orders.total', 'DESC')->orderBy('orders.id', 'DESC'),
                'total_asc'  => $builder->orderBy('orders.total', 'ASC')->orderBy('orders.id', 'ASC'),
                default      => $builder->orderBy($ref, 'DESC', false)->orderBy('orders.id', 'DESC'),
            };

            $orders = $builder->limit($chunkSize, $offset)->get()->getResultArray();
            if ($orders === []) {
                break;
            }

            $orderIds = array_map(static fn (array $r): int => (int) $r['id'], $orders);
            $itemRows = $this->db->table('order_items')
                ->select('order_items.order_id, order_items.item_name, categories.name AS category_name')
                ->join('items', 'items.id = order_items.item_id', 'left')
                ->join('categories', 'categories.id = items.category_id', 'left')
                ->whereIn('order_items.order_id', $orderIds)
                ->orderBy('order_items.id', 'ASC')
                ->get()
                ->getResultArray();

            $itemsMap = [];
            $catsMap  = [];
            foreach ($itemRows as $ir) {
                $oid = (int) $ir['order_id'];
                $itemsMap[$oid][] = (string) $ir['item_name'];
                $catName          = trim((string) ($ir['category_name'] ?? ''));
                if ($catName !== '' && ! in_array($catName, $catsMap[$oid] ?? [], true)) {
                    $catsMap[$oid][] = $catName;
                }
            }

            foreach ($orders as $ord) {
                $oid        = (int) $ord['id'];
                $items      = $itemsMap[$oid] ?? [];
                $categories = $catsMap[$oid] ?? [];

                $hasMethod = ! empty($ord['payment_type']) || ! empty($ord['payment_method']);
                $methodLbl = $hasMethod
                    ? OrderModel::paymentLabel($ord['payment_type'] ?? null, $ord['payment_method'] ?? null)
                    : '';

                $reportDate = ! empty($ord['report_date'])
                    ? date('Y-m-d H:i:s', strtotime((string) $ord['report_date']))
                    : '';

                $row = [
                    self::sanitizeCsvCell((string) $ord['order_number']),
                    self::sanitizeCsvCell($reportDate),
                    self::sanitizeCsvCell((string) ($ord['user_name'] ?? '')),
                    self::sanitizeCsvCell((string) ($ord['user_email'] ?? '')),
                    self::sanitizeCsvCell((string) ($ord['recipient_name'] ?? '')),
                    self::sanitizeCsvCell((string) ($ord['city'] ?? '')),
                    self::sanitizeCsvCell((string) ($ord['province'] ?? '')),
                    self::sanitizeCsvCell(implode(' | ', $items)),
                    self::sanitizeCsvCell(implode(' | ', $categories)),
                    count($items),
                    (int) $ord['subtotal'],
                    (int) $ord['shipping_fee'],
                    (int) $ord['total'],
                    self::sanitizeCsvCell($methodLbl),
                    self::sanitizeCsvCell(OrderModel::statusLabel((string) $ord['status'])),
                    self::sanitizeCsvCell((string) ($ord['courier'] ?? '')),
                    self::sanitizeCsvCell((string) ($ord['tracking_number'] ?? '')),
                ];

                fputcsv($stream, $row, ';', '"', '\\');
            }

            if (count($orders) < $chunkSize) {
                break;
            }
            $offset += $chunkSize;
        }
    }

    /**
     * Protect against CSV formula injection (Excel / Calc / Sheets).
     */
    public static function sanitizeCsvCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{total_orders: int, paid_orders: int, revenue: int, avg_order_value: int, items_sold: int, awaiting_payment: int, cancelled_expired: int}
     */
    private function aggregateMetrics(array $filters, string $startDt, string $endDt): array
    {
        $paidList = $this->paidStatusSqlList();

        $builder = $this->db->table('orders')
            ->select("
                COUNT(orders.id) AS total_orders,
                SUM(CASE WHEN orders.status IN ({$paidList}) THEN 1 ELSE 0 END) AS paid_orders,
                COALESCE(SUM(CASE WHEN orders.status IN ({$paidList}) THEN orders.total ELSE 0 END), 0) AS revenue,
                SUM(CASE WHEN orders.status = 'awaiting_payment' THEN 1 ELSE 0 END) AS awaiting_payment,
                SUM(CASE WHEN orders.status IN ('cancelled', 'expired') THEN 1 ELSE 0 END) AS cancelled_expired
            ", false);

        $this->applyBaseConditions($builder, $filters, $startDt, $endDt);
        $row = $builder->get()->getRowArray() ?? [];

        $itemsBuilder = $this->db->table('order_items')
            ->select('COUNT(order_items.id) AS items_sold', false)
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->join('items', 'items.id = order_items.item_id', 'left')
            ->whereIn('orders.status', self::PAID_STATUSES);

        $this->applyBaseConditions($itemsBuilder, $filters, $startDt, $endDt, false);
        $itemRow = $itemsBuilder->get()->getRowArray() ?? [];

        $paidOrders = (int) ($row['paid_orders'] ?? 0);
        $revenue    = (int) ($row['revenue'] ?? 0);

        return [
            'total_orders'      => (int) ($row['total_orders'] ?? 0),
            'paid_orders'       => $paidOrders,
            'revenue'           => $revenue,
            'avg_order_value'   => $paidOrders > 0 ? (int) round($revenue / $paidOrders) : 0,
            'items_sold'        => (int) ($itemRow['items_sold'] ?? 0),
            'awaiting_payment'  => (int) ($row['awaiting_payment'] ?? 0),
            'cancelled_expired' => (int) ($row['cancelled_expired'] ?? 0),
        ];
    }

    /**
     * Apply shared date, status, category, and search WHERE clauses to a query builder.
     *
     * @param object               $builder
     * @param array<string, mixed> $filters
     */
    private function applyBaseConditions($builder, array $filters, string $startDt, string $endDt, bool $useCategoryExists = true): void
    {
        $ref = self::REPORT_DATE_EXPR;
        $builder->where("{$ref} >=", $startDt)
            ->where("{$ref} <=", $endDt);

        if (! empty($filters['statuses'])) {
            $builder->whereIn('orders.status', $filters['statuses']);
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            if ($useCategoryExists) {
                $builder->where(
                    "EXISTS (SELECT 1 FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = orders.id AND it.category_id = {$categoryId})",
                    null,
                    false
                );
            } else {
                $builder->where('items.category_id', $categoryId);
            }
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $escaped = $this->db->escapeLikeString($q);
            $like    = "'%{$escaped}%'";
            $builder->where(
                "(orders.order_number LIKE {$like} OR orders.recipient_name LIKE {$like} OR EXISTS (SELECT 1 FROM users u WHERE u.id = orders.user_id AND (u.name LIKE {$like} OR u.email LIKE {$like})))",
                null,
                false
            );
        }
    }

    private function paidStatusSqlList(): string
    {
        return implode(', ', array_map(
            fn (string $s): string => $this->db->escape($s),
            self::PAID_STATUSES
        ));
    }

    private function parseDateStrict(string $value): ?DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $this->tz);
        if ($dt === false || $dt->format('Y-m-d') !== $value) {
            return null;
        }

        return $dt;
    }

    /**
     * Returns rounded percentage delta vs previous period, or null when previous value is zero.
     */
    private function percentChange(int $current, int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
