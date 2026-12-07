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

        return view('pages/catalog', [
            'title'           => 'All Catalog — PocketThrift Curated 1-of-1 Vault',
            'metaDescription' => 'Browse all curated 1-of-1 preloved Acubi, Y2K, oversize, and sporty casual streetwear pieces.',
            'activeNav'       => 'catalog',
            'searchTerm'      => $filters['q'],
            'filters'         => $result['filters'],
            'items'           => $result['items'],
            'totalCount'      => $result['total'],
            'hasMore'         => $result['hasMore'],
            'statusCounts'    => $itemModel->getStatusCounts(),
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
