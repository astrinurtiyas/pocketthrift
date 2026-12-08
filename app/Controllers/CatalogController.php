<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Services\StockLockService;
use CodeIgniter\HTTP\ResponseInterface;

class CatalogController extends BaseController
{
    private const PER_PAGE = 12;

    public function index(): string
    {
        (new StockLockService())->releaseExpired();

        $itemModel = model(ItemModel::class);
        $rawQuery  = $this->request->getGet() ?? [];
        $filters   = ItemModel::sanitizeFilters($rawQuery);
        $result    = $itemModel->getCatalogPage($filters, $filters['page'], self::PER_PAGE);

        $viewFilters = $result['filters'];
        if ($viewFilters['garment_type'] === 'all' && array_key_exists($viewFilters['category'], ItemModel::GARMENT_TYPES)) {
            $viewFilters['garment_type'] = $viewFilters['category'];
            $viewFilters['category']     = 'all';
        }

        return view('pages/catalog', [
            'title'              => 'Semua Katalog — PocketThrift Koleksi 1-of-1 Terkurasi',
            'metaDescription'    => 'Jelajahi seluruh koleksi preloved 1-of-1 pilihan bergaya Acubi, Y2K, oversize, dan sporty casual.',
            'activeNav'          => 'catalog',
            'searchTerm'         => $filters['q'],
            'filters'            => $viewFilters,
            'garmentTypeOptions' => $itemModel->getGarmentTypeOptions(),
            'items'              => $result['items'],
            'totalCount'         => $result['total'],
            'hasMore'            => $result['hasMore'],
            'statusCounts'       => $itemModel->getStatusCounts(),
        ]);
    }

    public function grid(): ResponseInterface
    {
        (new StockLockService())->releaseExpired();

        $itemModel = model(ItemModel::class);
        $rawQuery  = $this->request->getGet() ?? [];
        $filters   = ItemModel::sanitizeFilters($rawQuery);
        $result    = $itemModel->getCatalogPage($filters, $filters['page'], self::PER_PAGE);

        $html = $result['items'] === []
            ? ''
            : view('partials/catalog_grid', ['items' => $result['items']], ['debug' => false]);

        return $this->response->setJSON([
            'html'    => $html,
            'count'   => $result['total'],
            'hasMore' => $result['hasMore'],
            'page'    => $result['filters']['page'],
        ]);
    }
}
