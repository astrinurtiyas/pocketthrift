<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\ItemModel;
use CodeIgniter\HTTP\RedirectResponse;

class CategoryController extends BaseAdminController
{
    public function index(): string
    {
        $categories = model(CategoryModel::class)
            ->select("
                categories.*,
                COUNT(items.id) AS total_items,
                SUM(CASE WHEN items.status = 'available' THEN 1 ELSE 0 END) AS available_count,
                SUM(CASE WHEN items.status = 'booked' THEN 1 ELSE 0 END) AS booked_count,
                SUM(CASE WHEN items.status = 'sold' THEN 1 ELSE 0 END) AS sold_count
            ", false)
            ->join('items', 'items.category_id = categories.id', 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.id', 'ASC')
            ->findAll();

        return view('admin/categories', [
            'title'          => 'Categories — PocketThrift Admin',
            'activeAdminNav' => 'categories',
            'stats'          => $this->getAdminStats(),
            'categories'     => $categories,
        ]);
    }

    public function create(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->to('/admin/categories')->with('error', 'Category name is required (max 80 characters).');
        }

        $catModel = model(CategoryModel::class);
        $slug     = $this->generateUniqueSlug($name);

        $catModel->insert([
            'name' => $name,
            'slug' => $slug,
        ]);

        return redirect()->to('/admin/categories')->with('success', 'Category "' . $name . '" added.');
    }

    public function update(int $id): RedirectResponse
    {
        $catModel = model(CategoryModel::class);
        $existing = $catModel->find($id);
        if (! $existing) {
            return redirect()->to('/admin/categories')->with('error', 'Category not found.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->to('/admin/categories')->with('error', 'Category name is required (max 80 characters).');
        }

        $slug = $this->generateUniqueSlug($name, $id);
        $catModel->update($id, [
            'name' => $name,
            'slug' => $slug,
        ]);

        return redirect()->to('/admin/categories')->with('success', 'Category renamed to "' . $name . '".');
    }

    public function delete(int $id): RedirectResponse
    {
        $catModel = model(CategoryModel::class);
        $existing = $catModel->find($id);
        if (! $existing) {
            return redirect()->to('/admin/categories')->with('error', 'Category not found.');
        }

        $inUseCount = model(ItemModel::class)->where('category_id', $id)->countAllResults();
        if ($inUseCount > 0) {
            return redirect()->to('/admin/categories')->with(
                'error',
                sprintf('Cannot delete "%s" because %d item(s) still use it.', $existing['name'], $inUseCount)
            );
        }

        $catModel->delete($id);

        return redirect()->to('/admin/categories')->with('success', 'Category "' . $existing['name'] . '" deleted.');
    }

    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'category';
        }

        $catModel = model(CategoryModel::class);
        $slug     = $base;
        $counter  = 2;

        while (true) {
            $query = $catModel->where('slug', $slug);
            if ($excludeId !== null) {
                $query->where('id !=', $excludeId);
            }
            if (! $query->first()) {
                return $slug;
            }
            $slug = $base . '-' . $counter;
            $counter++;
        }
    }
}
