<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Services\ReportService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class ReportController extends BaseAdminController
{
    public function index(): string
    {
        $reportService = new ReportService();
        $filters       = $reportService->parseFilters($this->request->getGet() ?? []);

        $summary    = $reportService->getSummary($filters);
        $trend      = $reportService->getTrend($filters);
        $breakdowns = $reportService->getBreakdowns($filters);
        $ordersPage = $reportService->getOrdersPage($filters, 20);
        $categories = model(CategoryModel::class)->orderBy('name', 'ASC')->findAll();

        $exportQuery = http_build_query($reportService->buildQueryParams($filters));
        $dataQuery   = http_build_query($reportService->buildQueryParams($filters));

        return view('admin/reports', [
            'title'          => 'Laporan Pesanan — PocketThrift Admin',
            'activeAdminNav' => 'reports',
            'stats'          => $this->getAdminStats(),
            'filters'        => $filters,
            'summary'        => $summary,
            'trend'          => $trend,
            'breakdowns'     => $breakdowns,
            'ordersPage'     => $ordersPage,
            'categories'     => $categories,
            'exportUrl'      => site_url('admin/reports/export') . ($exportQuery !== '' ? '?' . $exportQuery : ''),
            'dataUrl'        => site_url('admin/reports/data') . ($dataQuery !== '' ? '?' . $dataQuery : ''),
            'reportService'  => $reportService,
        ]);
    }

    public function data(): ResponseInterface
    {
        $reportService = new ReportService();
        $filters       = $reportService->parseFilters($this->request->getGet() ?? []);

        $summary    = $reportService->getSummary($filters);
        $trend      = $reportService->getTrend($filters);
        $breakdowns = $reportService->getBreakdowns($filters);

        return $this->response
            ->setStatusCode($filters['is_valid'] ? 200 : 422)
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'ok'         => $filters['is_valid'],
                'error'      => $filters['error'],
                'filters'    => [
                    'preset'      => $filters['preset'],
                    'start'       => $filters['start'],
                    'end'         => $filters['end'],
                    'days'        => $filters['days'],
                    'granularity' => $filters['granularity'],
                    'statuses'    => $filters['statuses'],
                    'category_id' => $filters['category_id'],
                    'q'           => $filters['q'],
                ],
                'summary'    => $summary,
                'trend'      => $trend,
                'breakdowns' => $breakdowns,
            ]);
    }

    public function export(): ResponseInterface|RedirectResponse
    {
        $reportService = new ReportService();
        $filters       = $reportService->parseFilters($this->request->getGet() ?? []);

        if (! $filters['is_valid']) {
            return redirect()->to('/admin/reports')
                ->with('error', $filters['error'] ?? 'Rentang tanggal tidak valid.');
        }

        $filename = $reportService->buildCsvFilename($filters);
        $stream   = fopen('php://temp', 'r+');
        if ($stream === false) {
            return redirect()->to('/admin/reports')->with('error', 'Gagal menyiapkan file CSV.');
        }

        $reportService->writeCsvToStream($filters, $stream, 500);
        rewind($stream);
        $csvBody = (string) stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($csvBody);
    }
}
