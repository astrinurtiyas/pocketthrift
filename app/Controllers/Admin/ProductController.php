<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderItemModel;
use App\Services\ImageService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class ProductController extends BaseAdminController
{
    private const PER_PAGE          = 15;
    private const MAX_IMAGE_BYTES   = 2 * 1024 * 1024;
    private const ALLOWED_MIME_LIST = ['image/jpeg', 'image/png', 'image/webp'];

    public function index(): string
    {
        (new StockLockService())->releaseExpired();

        $itemModel     = model(ItemModel::class);
        $categoryModel = model(CategoryModel::class);

        $q          = trim((string) ($this->request->getGet('q') ?? ''));
        $status     = trim((string) ($this->request->getGet('status') ?? 'all'));
        $categoryId = trim((string) ($this->request->getGet('category') ?? 'all'));

        $builder = $itemModel
            ->select('items.*, categories.name AS category_name')
            ->join('categories', 'categories.id = items.category_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('items.name', $q)
                ->orLike('items.sku', $q)
                ->groupEnd();
        }

        if (in_array($status, [ItemModel::STATUS_AVAILABLE, ItemModel::STATUS_BOOKED, ItemModel::STATUS_SOLD], true)) {
            $builder->where('items.status', $status);
        }

        if (is_numeric($categoryId) && (int) $categoryId > 0) {
            $builder->where('items.category_id', (int) $categoryId);
        }

        $items = $builder
            ->orderBy('items.id', 'DESC')
            ->paginate(self::PER_PAGE);

        return view('admin/products', [
            'title'          => 'Products (1-of-1) — PocketThrift Admin',
            'activeAdminNav' => 'products',
            'stats'          => $this->getAdminStats(),
            'items'          => $items,
            'pager'          => $itemModel->pager,
            'categories'     => $categoryModel->orderBy('id', 'ASC')->findAll(),
            'suggestedSku'   => $this->suggestNextSku(),
            'filters'        => [
                'q'        => $q,
                'status'   => $status,
                'category' => $categoryId,
            ],
        ]);
    }

    public function showJson(int $id): ResponseInterface
    {
        $item = model(ItemModel::class)->find($id);
        if (! $item) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Product not found.',
                'csrf'    => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'ok'   => true,
            'item' => $item,
            'csrf' => csrf_hash(),
        ]);
    }

    public function create(): ResponseInterface|RedirectResponse
    {
        return $this->saveProduct(null);
    }

    public function update(int $id): ResponseInterface|RedirectResponse
    {
        return $this->saveProduct($id);
    }

    public function delete(int $id): ResponseInterface|RedirectResponse
    {
        $itemModel = model(ItemModel::class);
        $item      = $itemModel->find($id);

        if (! $item) {
            return $this->respondDeleteResult(false, 'Product not found.', 404);
        }

        $inOrderCount = model(OrderItemModel::class)->where('item_id', $id)->countAllResults();
        if ($inOrderCount > 0) {
            return $this->respondDeleteResult(
                false,
                'Cannot delete this 1-of-1 piece because it is referenced in an order.',
                409
            );
        }

        $filesToDelete = $this->collectItemImagePaths($item);
        $itemModel->delete($id);

        foreach ($filesToDelete as $relPath) {
            $this->deletePublicUploadIfOwned($relPath);
        }

        return $this->respondDeleteResult(true, 'Product "' . $item['name'] . '" deleted from vault.');
    }

    private function saveProduct(?int $id): ResponseInterface|RedirectResponse
    {
        $isEdit    = $id !== null;
        $itemModel = model(ItemModel::class);
        $existing  = null;

        if ($isEdit) {
            $existing = $itemModel->find($id);
            if (! $existing) {
                return $this->respondFormResult(false, 'Product not found.', [], 404);
            }
        }

        $rawSku = strtoupper(trim((string) $this->request->getPost('sku')));
        $sku    = $rawSku !== '' ? $rawSku : ($existing['sku'] ?? $this->suggestNextSku());

        $rules = [
            'name'                => 'required|min_length[2]|max_length[160]',
            'category_id'         => 'required|is_natural_no_zero',
            'style'               => 'required|in_list[girly,y2k,oversize,sporty_casual]',
            'garment_type'        => 'required|in_list[Outerwear & Shackets,Cargo & Pants,Tops & Boleros,Parachute Skirts,Footwear & Boots,Bags & Accessories]',
            'size'                => 'required|in_list[XS,S,M,L,XL,One Size]',
            'price'               => 'required|integer|greater_than[0]',
            'measure_chest_cm'    => 'permit_empty|integer|greater_than[0]|less_than[300]',
            'measure_length_cm'   => 'permit_empty|integer|greater_than[0]|less_than[300]',
            'measure_shoulder_cm' => 'permit_empty|integer|greater_than[0]|less_than[300]',
            'condition_grade'     => 'required|in_list[pristine,great,raw]',
            'condition_note'      => 'required|min_length[3]',
            'description'         => 'permit_empty|max_length[2000]',
            'styling_tips'        => 'permit_empty|max_length[4000]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondFormResult(false, 'Please fix the highlighted validation errors.', $this->validator->getErrors(), 422);
        }

        $errors = [];

        // Validate category exists in DB
        $categoryId = (int) $this->request->getPost('category_id');
        if (! model(CategoryModel::class)->find($categoryId)) {
            $errors['category_id'] = 'Selected category does not exist.';
        }

        // Validate unique SKU
        if (mb_strlen($sku) > 32) {
            $errors['sku'] = 'SKU cannot exceed 32 characters.';
        } else {
            $skuDup = $itemModel->where('sku', $sku);
            if ($isEdit) {
                $skuDup->where('id !=', $id);
            }
            if ($skuDup->first()) {
                $errors['sku'] = 'SKU "' . $sku . '" is already in use.';
            }
        }

        // Validate image uploads
        $frontFile = $this->request->getFile('image_front');
        $hoverFile = $this->request->getFile('image_hover');
        $extraList = $this->request->getFileMultiple('extra_images') ?? [];

        if (! $isEdit && (! $frontFile || $frontFile->getError() === UPLOAD_ERR_NO_FILE)) {
            $errors['image_front'] = 'Primary front photo is required.';
        }

        if ($frontFile && $frontFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if ($msg = $this->validateImageFile($frontFile)) {
                $errors['image_front'] = $msg;
            }
        }

        if ($hoverFile && $hoverFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if ($msg = $this->validateImageFile($hoverFile)) {
                $errors['image_hover'] = $msg;
            }
        }

        foreach ($extraList as $extraFile) {
            if ($extraFile && $extraFile->getError() !== UPLOAD_ERR_NO_FILE) {
                if ($msg = $this->validateImageFile($extraFile)) {
                    $errors['extra_images'] = $msg;
                    break;
                }
            }
        }

        if ($errors !== []) {
            return $this->respondFormResult(false, 'Please fix the highlighted validation errors.', $errors, 422);
        }

        $name = trim((string) $this->request->getPost('name'));
        $slug = $this->generateUniqueSlug($name, $id);

        $imageFrontPath = $existing['image_front'] ?? null;
        if ($frontFile && $frontFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newFront = $this->storeUploadedItemImage($frontFile);
            if ($isEdit && ! empty($existing['image_front'])) {
                $this->deletePublicUploadIfOwned((string) $existing['image_front']);
            }
            $imageFrontPath = $newFront;
        }

        $imageHoverPath = $existing['image_hover'] ?? null;
        if ($hoverFile && $hoverFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newHover = $this->storeUploadedItemImage($hoverFile);
            if ($isEdit && ! empty($existing['image_hover'])) {
                $this->deletePublicUploadIfOwned((string) $existing['image_hover']);
            }
            $imageHoverPath = $newHover;
        }

        $extraPaths     = [];
        $hasNewExtras   = false;
        foreach ($extraList as $extraFile) {
            if ($extraFile && $extraFile->getError() !== UPLOAD_ERR_NO_FILE) {
                $hasNewExtras = true;
                $extraPaths[] = $this->storeUploadedItemImage($extraFile);
            }
        }

        if ($hasNewExtras) {
            if ($isEdit && ! empty($existing['extra_images'])) {
                $oldExtras = json_decode((string) $existing['extra_images'], true);
                if (is_array($oldExtras)) {
                    foreach ($oldExtras as $oldExtra) {
                        if (is_string($oldExtra)) {
                            $this->deletePublicUploadIfOwned($oldExtra);
                        }
                    }
                }
            }
            $extraJson = json_encode($extraPaths);
        } else {
            $extraJson = $existing['extra_images'] ?? json_encode([]);
        }

        $chest    = $this->request->getPost('measure_chest_cm');
        $length   = $this->request->getPost('measure_length_cm');
        $shoulder = $this->request->getPost('measure_shoulder_cm');

        // Admins cannot manually set status to booked or sold
        $data = [
            'category_id'         => $categoryId,
            'sku'                 => $sku,
            'slug'                => $slug,
            'name'                => $name,
            'description'         => trim((string) $this->request->getPost('description')) ?: null,
            'style'               => (string) $this->request->getPost('style'),
            'garment_type'        => (string) $this->request->getPost('garment_type'),
            'size'                => (string) $this->request->getPost('size'),
            'price'               => (int) $this->request->getPost('price'),
            'measure_chest_cm'    => $chest !== '' && $chest !== null ? (int) $chest : null,
            'measure_length_cm'   => $length !== '' && $length !== null ? (int) $length : null,
            'measure_shoulder_cm' => $shoulder !== '' && $shoulder !== null ? (int) $shoulder : null,
            'condition_grade'     => (string) $this->request->getPost('condition_grade'),
            'condition_note'      => trim((string) $this->request->getPost('condition_note')),
            'styling_tips'        => trim((string) $this->request->getPost('styling_tips')) ?: null,
            'image_front'         => $imageFrontPath,
            'image_hover'         => $imageHoverPath,
            'extra_images'        => $extraJson,
        ];

        if (! $isEdit) {
            $data['status'] = ItemModel::STATUS_AVAILABLE;
            $itemModel->skipValidation(true)->insert($data);

            return $this->respondFormResult(true, 'Piece "' . $name . '" published to Live Vault (1 Stock).');
        }

        $itemModel->skipValidation(true)->update($id, $data);

        return $this->respondFormResult(true, 'Piece "' . $name . '" updated.');
    }

    private function validateImageFile(UploadedFile $file): ?string
    {
        if (! $file->isValid() || $file->hasMoved()) {
            return 'Uploaded image file is invalid.';
        }
        if ($file->getSize() > self::MAX_IMAGE_BYTES) {
            return 'Image exceeds maximum size of 2 MB.';
        }
        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIME_LIST, true)) {
            return 'Only JPG, PNG, and WEBP images are allowed.';
        }

        return null;
    }

    private function storeUploadedItemImage(UploadedFile $file): string
    {
        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'items';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $randomName = $file->getRandomName();
        $file->move($uploadDir, $randomName);

        (new ImageService())->resizeToMaxLongSide($uploadDir . DIRECTORY_SEPARATOR . $randomName, ImageService::MAX_LONG_SIDE);

        return 'uploads/items/' . $randomName;
    }

    private function deletePublicUploadIfOwned(string $relativePath): void
    {
        if (! str_starts_with($relativePath, 'uploads/items/')) {
            return;
        }

        $filename = basename($relativePath);
        $fullPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'items' . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * @return list<string>
     */
    private function collectItemImagePaths(array $item): array
    {
        $paths = [];
        if (! empty($item['image_front'])) {
            $paths[] = (string) $item['image_front'];
        }
        if (! empty($item['image_hover'])) {
            $paths[] = (string) $item['image_hover'];
        }
        if (! empty($item['extra_images'])) {
            $decoded = json_decode((string) $item['extra_images'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $p) {
                    if (is_string($p)) {
                        $paths[] = $p;
                    }
                }
            }
        }

        return array_values(array_unique($paths));
    }

    private function suggestNextSku(): string
    {
        $rows = model(ItemModel::class)->select('sku')->like('sku', 'PT-', 'after')->findAll();
        $max  = 0;

        foreach ($rows as $row) {
            if (preg_match('/^PT-(\d+)$/i', (string) $row['sku'], $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'PT-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        helper('text');
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'piece';
        }

        $itemModel = model(ItemModel::class);
        $slug      = $base;
        $counter   = 2;

        while (true) {
            $query = $itemModel->where('slug', $slug);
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

    /**
     * @param array<string, string> $errors
     */
    private function respondFormResult(bool $ok, string $message, array $errors = [], int $status = 200): ResponseInterface|RedirectResponse
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'ok'      => $ok,
                'message' => $message,
                'errors'  => $errors,
                'csrf'    => csrf_hash(),
            ]);
        }

        if ($ok) {
            return redirect()->to('/admin/products')->with('success', $message);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }

    private function respondDeleteResult(bool $ok, string $message, int $status = 200): ResponseInterface|RedirectResponse
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'ok'      => $ok,
                'message' => $message,
                'csrf'    => csrf_hash(),
            ]);
        }

        return redirect()->to('/admin/products')->with($ok ? 'success' : 'error', $message);
    }
}
