<?php
use App\Models\OrderModel;
use App\Services\ReportService;

$cur        = $summary['current'] ?? [];
$deltas     = $summary['deltas'] ?? [];
$rows       = $ordersPage['rows'] ?? [];
$totals     = $ordersPage['totals'] ?? [];
$totalRows  = (int) ($ordersPage['total_rows'] ?? 0);
$page       = (int) ($ordersPage['page'] ?? 1);
$totalPages = (int) ($ordersPage['total_pages'] ?? 1);
$perPage    = (int) ($ordersPage['per_page'] ?? 20);

$categoriesList     = $breakdowns['categories'] ?? [];
$stylesList         = $breakdowns['styles'] ?? [];
$statusesList       = $breakdowns['statuses'] ?? [];
$paymentMethodsList = $breakdowns['payment_methods'] ?? [];

$selectedStatuses = $filters['statuses'] ?? [];
$currentSort      = (string) ($filters['sort'] ?? 'date_desc');
$dateNextSort     = $currentSort === 'date_desc' ? 'date_asc' : 'date_desc';
$totalNextSort    = $currentSort === 'total_desc' ? 'total_asc' : 'total_desc';

$renderDelta = static function (?float $pct): string {
    if ($pct === null) {
        return '';
    }
    $isUp  = $pct > 0;
    $isNeg = $pct < 0;
    $arrow = $isUp ? '▲' : ($isNeg ? '▼' : '•');
    $cls   = $isUp ? 'bg-accent text-charcoal border-charcoal' : ($isNeg ? 'bg-surface text-charcoal border-charcoal-soft' : 'bg-surface text-gray-pt border-charcoal-soft');
    $sign  = $isUp ? '+' : '';

    return sprintf(
        '<span class="badge rounded-0 border font-mono-pt text-mono-sm px-2 py-1 %s" title="Dibanding periode sebelumnya">%s %s%s%%</span>',
        $cls,
        $arrow,
        $sign,
        number_format($pct, 1, ',', '.')
    );
};

$buildReportUrl = static function (array $overrides = []) use ($reportService, $filters): string {
    $params = $reportService->buildQueryParams($filters, $overrides);
    $qs     = http_build_query($params);

    return site_url('admin/reports') . ($qs !== '' ? '?' . $qs : '');
};

$kpis = [
    [
        'label' => 'Total Pesanan',
        'value' => number_format((int) ($cur['total_orders'] ?? 0), 0, ',', '.'),
        'icon'  => 'receipt_long',
        'delta' => $deltas['total_orders'] ?? null,
        'dark'  => false,
    ],
    [
        'label' => 'Pendapatan (Paid)',
        'value' => rupiah((int) ($cur['revenue'] ?? 0)),
        'icon'  => 'payments',
        'delta' => $deltas['revenue'] ?? null,
        'dark'  => true,
    ],
    [
        'label' => 'Rata-rata Nilai Pesanan',
        'value' => rupiah((int) ($cur['avg_order_value'] ?? 0)),
        'icon'  => 'analytics',
        'delta' => $deltas['avg_order_value'] ?? null,
        'dark'  => false,
    ],
    [
        'label' => 'Barang Terjual',
        'value' => number_format((int) ($cur['items_sold'] ?? 0), 0, ',', '.') . ' pcs',
        'icon'  => 'shopping_bag',
        'delta' => $deltas['items_sold'] ?? null,
        'dark'  => false,
    ],
    [
        'label' => 'Menunggu Pembayaran',
        'value' => number_format((int) ($cur['awaiting_payment'] ?? 0), 0, ',', '.'),
        'icon'  => 'hourglass_top',
        'delta' => $deltas['awaiting_payment'] ?? null,
        'dark'  => false,
    ],
    [
        'label' => 'Dibatalkan / Kedaluwarsa',
        'value' => number_format((int) ($cur['cancelled_expired'] ?? 0), 0, ',', '.'),
        'icon'  => 'cancel',
        'delta' => $deltas['cancelled_expired'] ?? null,
        'dark'  => false,
    ],
];
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- PAGE HEADER & ACTIONS -->
<section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 pb-3 border-bottom border-2 border-charcoal">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-mono-sm text-uppercase">Laporan</span>
      <span class="text-mono-sm text-gray-pt">Asia/Jakarta (WIB)</span>
    </div>
    <h1 class="text-headline-lg text-uppercase text-charcoal mb-1">Laporan Pesanan</h1>
    <p class="text-mono-sm text-charcoal mb-0">
      Periode: <strong><?= esc(date('d M Y', strtotime($filters['start']))) ?></strong>
      &ndash;
      <strong><?= esc(date('d M Y', strtotime($filters['end']))) ?></strong>
      (<?= esc((string) $filters['days']) ?> hari · dibanding <?= esc(date('d M Y', strtotime($filters['prev_start']))) ?> &ndash; <?= esc(date('d M Y', strtotime($filters['prev_end']))) ?>)
    </p>
  </div>

  <div class="d-flex flex-wrap gap-2 d-print-none">
    <a id="btn-export-csv" href="<?= esc($exportUrl) ?>" class="btn btn-pt btn-pt-primary d-inline-flex align-items-center gap-2 text-label-sm text-decoration-none">
      <span class="material-symbols-outlined text-body-md" aria-hidden="true">download</span>
      <span>Ekspor CSV</span>
    </a>
    <button type="button" id="btn-print-report" onclick="window.print()" class="btn btn-pt btn-pt-outline d-inline-flex align-items-center gap-2 text-label-sm">
      <span class="material-symbols-outlined text-body-md" aria-hidden="true">print</span>
      <span>Cetak</span>
    </button>
  </div>
</section>

<!-- INVALID FILTER ERROR ALERT -->
<?php if (! empty($filters['error'])): ?>
  <div class="alert rounded-0 bg-white border border-2 border-charcoal text-mono-sm text-charcoal py-3 px-4 mb-0 d-flex align-items-start gap-2" role="alert">
    <span class="material-symbols-outlined text-body-lg flex-shrink-0" aria-hidden="true">warning</span>
    <span><?= esc($filters['error']) ?></span>
  </div>
<?php endif; ?>

<!-- SHARED FILTER BAR -->
<section aria-label="Filter laporan" class="bg-white border border-2 border-charcoal p-3 p-md-4 d-print-none">
  <form id="report-filter-form" action="<?= site_url('admin/reports') ?>" method="GET" class="d-flex flex-column gap-3">

    <!-- Row 1: Preset buttons -->
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="text-mono-sm text-uppercase text-gray-pt fw-bold me-1">Periode:</span>
      <?php foreach (ReportService::PRESETS as $presetKey => $presetLabel): ?>
        <?php $isPresetActive = $filters['preset'] === $presetKey; ?>
        <button type="button"
                data-preset-btn="<?= esc($presetKey) ?>"
                class="btn btn-sm rounded-0 text-label-sm text-uppercase fw-bold px-3 py-1 border <?= $isPresetActive ? 'bg-charcoal text-accent border-charcoal' : 'bg-surface text-charcoal border-charcoal-soft' ?>">
          <?= esc($presetLabel) ?>
        </button>
      <?php endforeach; ?>
      <input type="hidden" id="report-preset-input" name="preset" value="<?= esc($filters['preset']) ?>">
    </div>

    <!-- Row 2: Custom date range, Category, Search -->
    <div class="row g-3 align-items-end">
      <div class="col-6 col-md-2 report-custom-date <?= $filters['preset'] === 'custom' ? '' : 'd-none' ?>">
        <label for="report-start" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">Dari Tanggal</label>
        <input type="date" id="report-start" name="start" value="<?= esc($filters['start']) ?>" class="form-control form-control-sm bg-surface rounded-0 font-mono-pt">
      </div>
      <div class="col-6 col-md-2 report-custom-date <?= $filters['preset'] === 'custom' ? '' : 'd-none' ?>">
        <label for="report-end" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">Sampai Tanggal</label>
        <input type="date" id="report-end" name="end" value="<?= esc($filters['end']) ?>" class="form-control form-control-sm bg-surface rounded-0 font-mono-pt">
      </div>

      <div class="col-12 col-md-3">
        <label for="report-category" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">Kategori</label>
        <select id="report-category" name="category_id" class="form-select form-select-sm bg-surface rounded-0 font-mono-pt">
          <option value="0" <?= (int) ($filters['category_id'] ?? 0) === 0 ? 'selected' : '' ?>>Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= esc((string) $cat['id']) ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
              <?= esc($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-5">
        <label for="report-search" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">Cari Pesanan / Pembeli</label>
        <input type="search" id="report-search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Nomor pesanan, nama, atau email pembeli..." class="form-control form-control-sm bg-surface rounded-0">
      </div>
    </div>

    <!-- Row 3: Status multi-select + Submit/Reset -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 pt-2 border-top border-charcoal-soft">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="text-mono-sm text-uppercase text-gray-pt fw-bold me-1">Status:</span>
        <?php foreach (ReportService::ALL_STATUSES as $stKey): ?>
          <?php $checked = in_array($stKey, $selectedStatuses, true); ?>
          <label class="form-check form-check-inline m-0 d-inline-flex align-items-center gap-1 bg-surface border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal">
            <input type="checkbox" class="form-check-input rounded-0 m-0" name="status[]" value="<?= esc($stKey) ?>" <?= $checked ? 'checked' : '' ?>>
            <span><?= esc(OrderModel::statusLabel($stKey)) ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="d-flex gap-2 flex-shrink-0">
        <button type="submit" class="btn btn-pt btn-pt-primary btn-sm px-4 text-label-sm">Terapkan</button>
        <a href="<?= site_url('admin/reports') ?>" class="btn btn-pt btn-pt-outline btn-sm px-3 text-label-sm text-decoration-none">Reset</a>
      </div>
    </div>
  </form>
</section>

<!-- SECTION 1: KPI CARDS -->
<section aria-label="Ringkasan KPI laporan" class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3">
  <?php foreach ($kpis as $kpi): ?>
    <div class="col">
      <div class="h-100 p-3 border border-2 border-charcoal d-flex flex-column justify-content-between gap-3 <?= $kpi['dark'] ? 'bg-charcoal text-white' : 'pt-card bg-white text-charcoal' ?>">
        <div class="d-flex align-items-start justify-content-between gap-2">
          <span class="text-mono-sm text-uppercase fw-bold <?= $kpi['dark'] ? 'text-accent' : 'text-charcoal' ?>"><?= esc($kpi['label']) ?></span>
          <span class="material-symbols-outlined text-body-lg <?= $kpi['dark'] ? 'text-accent' : 'text-charcoal' ?>" aria-hidden="true"><?= esc($kpi['icon']) ?></span>
        </div>
        <div>
          <div class="font-mono-pt fw-bold <?= $kpi['dark'] ? 'text-accent text-headline-sm' : 'text-charcoal text-headline-sm' ?> text-break">
            <?= esc($kpi['value']) ?>
          </div>
          <?php if ($kpi['delta'] !== null): ?>
            <div class="mt-2"><?= $renderDelta((float) $kpi['delta']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</section>

<!-- SECTION 2: TREND CHART -->
<section aria-label="Grafik tren pendapatan dan jumlah pesanan" class="bg-white border border-2 border-charcoal p-4">
  <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 border-bottom border-charcoal-soft mb-3">
    <div>
      <h2 class="text-headline-sm text-uppercase text-charcoal mb-1">
        Tren Pendapatan &amp; Pesanan (<?= $trend['granularity'] === 'week' ? 'Mingguan' : 'Harian' ?>)
      </h2>
      <p class="text-mono-sm text-gray-pt mb-0">
        Batang biru = pendapatan pesanan terbayar (Rp) · Garis hitam = jumlah pesanan.
        <?php if ($trend['granularity'] === 'week'): ?>
          Otomatis dikelompokkan per minggu karena rentang &gt; 92 hari.
        <?php endif; ?>
      </p>
    </div>
    <div class="d-flex align-items-center gap-3 text-mono-sm text-charcoal flex-shrink-0">
      <span class="d-inline-flex align-items-center gap-1"><span class="d-inline-block bg-accent border border-charcoal" style="width: 12px; height: 12px;"></span>Pendapatan</span>
      <span class="d-inline-flex align-items-center gap-1"><span class="d-inline-block bg-charcoal" style="width: 16px; height: 2px;"></span>Pesanan</span>
    </div>
  </div>

  <?php if (! empty($trend['has_data'])): ?>
    <div style="position: relative; width: 100%; height: 300px;">
      <canvas id="report-trend-chart"
              role="img"
              aria-label="Grafik batang pendapatan dan grafik garis jumlah pesanan dari <?= esc($filters['start']) ?> sampai <?= esc($filters['end']) ?>"></canvas>
    </div>

    <!-- Accessible text alternative for screen readers -->
    <div class="visually-hidden">
      <table>
        <caption>Ringkasan tren pendapatan dan jumlah pesanan</caption>
        <thead>
          <tr><th>Periode</th><th>Pendapatan</th><th>Jumlah Pesanan</th></tr>
        </thead>
        <tbody>
          <?php foreach ($trend['labels'] as $idx => $lbl): ?>
            <tr>
              <td><?= esc($lbl) ?></td>
              <td><?= esc(rupiah((int) ($trend['revenue'][$idx] ?? 0))) ?></td>
              <td><?= esc((string) ($trend['orders'][$idx] ?? 0)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="py-5 text-center text-mono-sm text-gray-pt bg-surface border border-charcoal-soft">
      <span class="material-symbols-outlined d-block fs-2 mb-2 text-charcoal" aria-hidden="true">show_chart</span>
      Belum ada data pesanan pada rentang tanggal dan filter yang dipilih.
    </div>
  <?php endif; ?>
</section>

<!-- SECTION 3: BREAKDOWNS -->
<section aria-label="Rincian kategori, style, status, dan metode pembayaran" class="row g-4">

  <!-- Breakdown: Category (Paid Orders) -->
  <div class="col-12 col-lg-6">
    <div class="pt-card bg-white border border-2 border-charcoal h-100">
      <div class="p-3 px-4 border-bottom border-charcoal-soft d-flex justify-content-between align-items-center">
        <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">Per Kategori</h2>
        <span class="text-mono-sm text-gray-pt">Pesanan Terbayar</span>
      </div>
      <?php if (empty($categoriesList)): ?>
        <div class="p-4 text-center text-mono-sm text-gray-pt">Belum ada item terjual pada periode ini.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 text-body-sm">
            <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
              <tr>
                <th class="py-2 px-3">Kategori</th>
                <th class="py-2 px-3 text-end">Unit</th>
                <th class="py-2 px-3 text-end">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categoriesList as $cat): ?>
                <tr>
                  <td class="py-2 px-3">
                    <div class="fw-semibold text-charcoal"><?= esc($cat['label']) ?></div>
                    <div class="pt-report-bar-track mt-1">
                      <div class="pt-report-bar-fill" style="width: <?= esc((string) $cat['pct']) ?>%;"></div>
                    </div>
                  </td>
                  <td class="py-2 px-3 text-end font-mono-pt text-nowrap"><?= esc((string) $cat['units']) ?></td>
                  <td class="py-2 px-3 text-end font-mono-pt fw-bold text-nowrap"><?= esc(rupiah((int) $cat['revenue'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Breakdown: Style (Paid Orders) -->
  <div class="col-12 col-lg-6">
    <div class="pt-card bg-white border border-2 border-charcoal h-100">
      <div class="p-3 px-4 border-bottom border-charcoal-soft d-flex justify-content-between align-items-center">
        <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">Per Gaya (Style)</h2>
        <span class="text-mono-sm text-gray-pt">Pesanan Terbayar</span>
      </div>
      <?php if (empty($stylesList)): ?>
        <div class="p-4 text-center text-mono-sm text-gray-pt">Belum ada item terjual pada periode ini.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 text-body-sm">
            <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
              <tr>
                <th class="py-2 px-3">Gaya</th>
                <th class="py-2 px-3 text-end">Unit</th>
                <th class="py-2 px-3 text-end">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stylesList as $st): ?>
                <tr>
                  <td class="py-2 px-3">
                    <div class="fw-semibold text-charcoal"><?= esc($st['label']) ?></div>
                    <div class="pt-report-bar-track mt-1">
                      <div class="pt-report-bar-fill-dark" style="width: <?= esc((string) $st['pct']) ?>%;"></div>
                    </div>
                  </td>
                  <td class="py-2 px-3 text-end font-mono-pt text-nowrap"><?= esc((string) $st['units']) ?></td>
                  <td class="py-2 px-3 text-end font-mono-pt fw-bold text-nowrap"><?= esc(rupiah((int) $st['revenue'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Breakdown: Status -->
  <div class="col-12 <?= ! empty($paymentMethodsList) ? 'col-lg-6' : '' ?>">
    <div class="pt-card bg-white border border-2 border-charcoal h-100">
      <div class="p-3 px-4 border-bottom border-charcoal-soft d-flex justify-content-between align-items-center">
        <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">Per Status Pesanan</h2>
        <span class="text-mono-sm text-gray-pt">Semua Status Terfilter</span>
      </div>
      <?php if (empty($statusesList)): ?>
        <div class="p-4 text-center text-mono-sm text-gray-pt">Tidak ada pesanan pada periode ini.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 text-body-sm">
            <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
              <tr>
                <th class="py-2 px-3">Status</th>
                <th class="py-2 px-3 text-end">Pesanan</th>
                <th class="py-2 px-3 text-end">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($statusesList as $st): ?>
                <tr>
                  <td class="py-2 px-3">
                    <div class="fw-semibold text-charcoal"><?= esc($st['label']) ?></div>
                    <div class="pt-report-bar-track mt-1">
                      <div class="pt-report-bar-fill" style="width: <?= esc((string) $st['pct']) ?>%;"></div>
                    </div>
                  </td>
                  <td class="py-2 px-3 text-end font-mono-pt text-nowrap"><?= esc((string) $st['count']) ?></td>
                  <td class="py-2 px-3 text-end font-mono-pt fw-bold text-nowrap">
                    <?= (int) $st['revenue'] > 0 ? esc(rupiah((int) $st['revenue'])) : '—' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Breakdown: Payment Method (shown when data exists) -->
  <?php if (! empty($paymentMethodsList)): ?>
    <div class="col-12 col-lg-6">
      <div class="pt-card bg-white border border-2 border-charcoal h-100">
        <div class="p-3 px-4 border-bottom border-charcoal-soft d-flex justify-content-between align-items-center">
          <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">Per Metode Pembayaran</h2>
          <span class="text-mono-sm text-gray-pt">Midtrans &amp; Legacy</span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 text-body-sm">
            <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
              <tr>
                <th class="py-2 px-3">Metode</th>
                <th class="py-2 px-3 text-end">Pesanan</th>
                <th class="py-2 px-3 text-end">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($paymentMethodsList as $pm): ?>
                <tr>
                  <td class="py-2 px-3">
                    <div class="fw-semibold text-charcoal"><?= esc($pm['label']) ?></div>
                    <div class="pt-report-bar-track mt-1">
                      <div class="pt-report-bar-fill-dark" style="width: <?= esc((string) $pm['pct']) ?>%;"></div>
                    </div>
                  </td>
                  <td class="py-2 px-3 text-end font-mono-pt text-nowrap"><?= esc((string) $pm['count']) ?></td>
                  <td class="py-2 px-3 text-end font-mono-pt fw-bold text-nowrap">
                    <?= (int) $pm['revenue'] > 0 ? esc(rupiah((int) $pm['revenue'])) : '—' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>

</section>

<!-- SECTION 4: ORDERS TABLE -->
<section aria-label="Tabel detail pesanan" class="bg-white border border-2 border-charcoal">
  <div class="p-3 px-4 border-bottom border-charcoal-soft d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">Detail Pesanan (<?= esc((string) $totalRows) ?>)</h2>
      <span class="text-mono-sm text-gray-pt">Menampilkan <?= esc((string) count($rows)) ?> baris di halaman <?= esc((string) $page) ?> dari <?= esc((string) $totalPages) ?></span>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-body-sm pt-print-expand-table">
      <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
        <tr>
          <th class="py-3 px-3">No. Pesanan</th>
          <th class="py-3 px-3">
            <a href="<?= esc($buildReportUrl(['sort' => $dateNextSort, 'page' => 1])) ?>" class="text-charcoal text-decoration-none d-inline-flex align-items-center gap-1">
              <span>Tanggal (WIB)</span>
              <span><?= $currentSort === 'date_asc' ? '▲' : ($currentSort === 'date_desc' ? '▼' : '↕') ?></span>
            </a>
          </th>
          <th class="py-3 px-3">Pembeli</th>
          <th class="py-3 px-3">Item</th>
          <th class="py-3 px-3 text-end">
            <a href="<?= esc($buildReportUrl(['sort' => $totalNextSort, 'page' => 1])) ?>" class="text-charcoal text-decoration-none d-inline-flex align-items-center gap-1">
              <span>Total</span>
              <span><?= $currentSort === 'total_asc' ? '▲' : ($currentSort === 'total_desc' ? '▼' : '↕') ?></span>
            </a>
          </th>
          <th class="py-3 px-3">Metode</th>
          <th class="py-3 px-3">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="7" class="py-5 text-center text-mono-sm text-gray-pt">
              Tidak ada pesanan yang cocok dengan filter saat ini.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <?php
            $status     = (string) $row['status'];
            $itemNames  = $row['item_names'] ?? [];
            $itemJoined = implode(', ', $itemNames);
            $hasMethod  = ! empty($row['payment_type']) || ! empty($row['payment_method']);
            $methodLbl  = $hasMethod ? OrderModel::paymentLabel($row['payment_type'] ?? null, $row['payment_method'] ?? null) : '—';
            $badgeCls   = match ($status) {
                OrderModel::STATUS_SHIPPED       => 'bg-charcoal text-accent border-charcoal',
                OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-white border-charcoal',
                OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal',
                default                          => 'bg-surface text-charcoal border-charcoal-soft',
            };
            ?>
            <tr>
              <td class="py-3 px-3 text-nowrap">
                <a href="<?= site_url('admin/orders?status=' . urlencode($status) . '#order-' . urlencode($row['order_number'])) ?>"
                   class="font-mono-pt fw-bold text-mono-sm text-charcoal text-decoration-underline">
                  #<?= esc($row['order_number']) ?>
                </a>
              </td>
              <td class="py-3 px-3 font-mono-pt text-mono-sm text-nowrap">
                <?= esc(date('d M Y, H:i', strtotime((string) $row['report_date']))) ?>
              </td>
              <td class="py-3 px-3">
                <div class="fw-semibold text-charcoal text-truncate" style="max-width: 180px;">
                  <?= esc($row['recipient_name'] ?: ($row['user_name'] ?? '-')) ?>
                </div>
                <div class="text-mono-sm text-gray-pt text-truncate" style="max-width: 180px;">
                  <?= esc($row['user_email'] ?? '-') ?>
                </div>
              </td>
              <td class="py-3 px-3">
                <div class="text-truncate" style="max-width: 240px;" title="<?= esc($itemJoined) ?>">
                  <?= esc($itemJoined !== '' ? $itemJoined : '—') ?>
                </div>
              </td>
              <td class="py-3 px-3 text-end font-mono-pt fw-bold text-nowrap">
                <?= esc(rupiah((int) $row['total'])) ?>
              </td>
              <td class="py-3 px-3 text-mono-sm text-nowrap">
                <?= esc($methodLbl) ?>
              </td>
              <td class="py-3 px-3 text-nowrap">
                <span class="badge rounded-0 border font-mono-pt text-mono-sm <?= $badgeCls ?>">
                  <?= esc(OrderModel::statusLabel($status)) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <?php if ($totalRows > 0): ?>
        <tfoot class="bg-surface border-top border-2 border-charcoal font-mono-pt text-mono-sm fw-bold">
          <tr>
            <td colspan="4" class="py-3 px-3 text-uppercase text-charcoal">
              Total Filter Aktif (<?= esc((string) ($totals['order_count'] ?? 0)) ?> pesanan · Pendapatan Paid: <?= esc(rupiah((int) ($totals['paid_revenue'] ?? 0))) ?>)
            </td>
            <td class="py-3 px-3 text-end text-charcoal text-nowrap">
              <?= esc(rupiah((int) ($totals['sum_total'] ?? 0))) ?>
            </td>
            <td colspan="2" class="py-3 px-3 text-gray-pt">
              Ongkir: <?= esc(rupiah((int) ($totals['sum_shipping'] ?? 0))) ?>
            </td>
          </tr>
        </tfoot>
      <?php endif; ?>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <div class="p-3 border-top border-charcoal-soft d-flex justify-content-between align-items-center flex-wrap gap-2 d-print-none">
      <div class="text-mono-sm text-gray-pt">
        Halaman <?= esc((string) $page) ?> dari <?= esc((string) $totalPages) ?>
      </div>
      <nav aria-label="Paginasi laporan pesanan">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link rounded-0 text-charcoal" href="<?= esc($buildReportUrl(['page' => max(1, $page - 1)])) ?>">Sebelumnya</a>
          </li>
          <?php
          $startPg = max(1, $page - 2);
          $endPg   = min($totalPages, $page + 2);
          for ($p = $startPg; $p <= $endPg; $p++):
          ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link rounded-0 <?= $p === $page ? 'bg-charcoal border-charcoal text-accent' : 'text-charcoal' ?>"
                 href="<?= esc($buildReportUrl(['page' => $p])) ?>"><?= esc((string) $p) ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link rounded-0 text-charcoal" href="<?= esc($buildReportUrl(['page' => min($totalPages, $page + 1)])) ?>">Berikutnya</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (! empty($trend['has_data'])): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"
        integrity="sha384-vsrfeLOOY6KuIYKDlmVH5UiBmgIdB1oEf7p01YgWHuqmOHfZr374+odEv96n9tNC"
        crossorigin="anonymous"></script>
<?php endif; ?>
<script>
  (function () {
    // 1. Preset selector toggles custom date inputs and submits cleanly
    const form = document.getElementById('report-filter-form');
    const presetInput = document.getElementById('report-preset-input');
    const customWraps = document.querySelectorAll('.report-custom-date');

    document.querySelectorAll('[data-preset-btn]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const key = btn.getAttribute('data-preset-btn') || '30d';
        if (presetInput) presetInput.value = key;

        document.querySelectorAll('[data-preset-btn]').forEach(function (other) {
          const isAct = other === btn;
          other.classList.toggle('bg-charcoal', isAct);
          other.classList.toggle('text-accent', isAct);
          other.classList.toggle('border-charcoal', isAct);
          other.classList.toggle('bg-surface', !isAct);
          other.classList.toggle('text-charcoal', !isAct);
          other.classList.toggle('border-charcoal-soft', !isAct);
        });

        const isCustom = key === 'custom';
        customWraps.forEach(function (el) {
          el.classList.toggle('d-none', !isCustom);
        });

        if (!isCustom && form) {
          form.submit();
        }
      });
    });

    // 2. Render Chart.js trend chart from /admin/reports/data payload (initial SSR + live-compatible)
    const canvas = document.getElementById('report-trend-chart');
    if (!canvas || typeof window.Chart === 'undefined') return;

    const initialTrend = <?= json_encode($trend, JSON_UNESCAPED_UNICODE) ?>;

    function formatRp(val) {
      return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    }

    function renderChart(trend) {
      new window.Chart(canvas.getContext('2d'), {
        data: {
          labels: trend.labels || [],
          datasets: [
            {
              type: 'bar',
              label: 'Pendapatan (Rp)',
              data: trend.revenue || [],
              backgroundColor: '#89CFF0',
              borderColor: '#141414',
              borderWidth: 1,
              yAxisID: 'yRevenue',
              order: 2
            },
            {
              type: 'line',
              label: 'Jumlah Pesanan',
              data: trend.orders || [],
              borderColor: '#141414',
              backgroundColor: '#141414',
              borderWidth: 2,
              pointRadius: 3,
              pointBackgroundColor: '#141414',
              tension: 0.15,
              yAxisID: 'yOrders',
              order: 1
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#141414',
              titleColor: '#89CFF0',
              bodyColor: '#FFFFFF',
              borderColor: '#89CFF0',
              borderWidth: 1,
              callbacks: {
                label: function (ctx) {
                  if (ctx.dataset.yAxisID === 'yRevenue') {
                    return 'Pendapatan: ' + formatRp(ctx.parsed.y);
                  }
                  return 'Pesanan: ' + ctx.parsed.y;
                }
              }
            }
          },
          scales: {
            x: {
              ticks: { color: '#8E8E93', maxRotation: 45, autoSkip: true },
              grid: { display: false }
            },
            yRevenue: {
              type: 'linear',
              position: 'left',
              beginAtZero: true,
              ticks: {
                color: '#8E8E93',
                callback: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); }
              },
              grid: { color: 'rgba(142, 142, 147, 0.25)' }
            },
            yOrders: {
              type: 'linear',
              position: 'right',
              beginAtZero: true,
              ticks: {
                color: '#141414',
                precision: 0
              },
              grid: { drawOnChartArea: false }
            }
          }
        }
      });
    }

    renderChart(initialTrend);
  })();
</script>
<?= $this->endSection() ?>
