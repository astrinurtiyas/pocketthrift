<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ItemModel;

class Home extends BaseController
{
    public function index(): string
    {
        $categoryModel = model(CategoryModel::class);
        $itemModel     = model(ItemModel::class);

        $categoriesRaw = $categoryModel->getWithAvailableCounts();
        $categoryMap   = [];
        foreach ($categoriesRaw as $cat) {
            $categoryMap[$cat['slug']] = $cat;
        }

        return view('pages/home', [
            'title'           => 'PocketThrift — Curated 1-of-1 Preloved Fashion',
            'metaDescription' => 'Curated preloved Korean Acubi, Y2K, and streetwear archive. Every piece is 1-of-1 stock — first pay first get.',
            'activeNav'       => 'home',
            'categoryMap'     => $categoryMap,
            'priceCounts'     => $itemModel->getPriceTierCounts(),
            'freshDrops'      => $itemModel->getFreshDrops(8),
            'statusCounts'    => $itemModel->getStatusCounts(),
        ]);
    }
}
