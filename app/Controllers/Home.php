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
            'title'           => 'PocketThrift — Koleksi Preloved 1-of-1 Terkurasi',
            'metaDescription' => 'Toko preloved terkurasi bergaya Korean Acubi, Y2K, dan streetwear pilihan. Setiap item hanya 1 stok — siapa cepat dia dapat.',
            'activeNav'       => 'home',
            'categoryMap'     => $categoryMap,
            'priceCounts'     => $itemModel->getPriceTierCounts(),
            'freshDrops'      => $itemModel->getFreshDrops(8),
            'statusCounts'    => $itemModel->getStatusCounts(),
        ]);
    }
}
