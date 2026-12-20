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
    private const MAX_EXTRA_IMAGES  = 4;
    private const ALLOWED_MIME_EXT  = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const ALLOWED_SORTS = [
        'newest',
        'price_asc',
        'price_desc',
        'name_asc',
    ];

    public function index(): string
    {
        (new StockLockService())->releaseExpired();

        $itemModel     = model(ItemModel::class);
        $categoryModel = model(CategoryModel::class);

        $categories = $categoryModel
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

        $allCounts = [
            'total'     => 0,
            'available' => 0,
            'booked'    => 0,
            'sold'      => 0,
        ];
        $catBySlug = [];
        $catById   = [];
        foreach ($categories as &$cat) {
            $cat['total_items']     = (int) ($cat['total_items'] ?? 0);
            $cat['available_count'] = (int) ($cat['available_count'] ?? 0);
            $cat['booked_count']    = (int) ($cat['booked_count'] ?? 0);
            $cat['sold_count']      = (int) ($cat['sold_count'] ?? 0);
            $allCounts['total']     += $cat['total_items'];
            $allCounts['available'] += $cat['available_count'];
            $allCounts['booked']    += $cat['booked_count'];
            $allCounts['sold']      += $cat['sold_count'];
            $catBySlug[strtolower((string) $cat['slug'])] = $cat;
            $catById[(int) $cat['id']]                    = $cat;
        }
        unset($cat);

        $q           = trim((string) ($this->request->getGet('q') ?? ''));
        $status      = trim((string) ($this->request->getGet('status') ?? 'all'));
        $categoryRaw = trim((string) ($this->request->getGet('category') ?? 'all'));
        $sortRaw     = strtolower(trim((string) ($this->request->getGet('sort') ?? 'newest')));
        $sort        = in_array($sortRaw, self::ALLOWED_SORTS, true) ? $sortRaw : 'newest';

        if (! in_array($status, ['all', ItemModel::STATUS_AVAILABLE, ItemModel::STATUS_BOOKED, ItemModel::STATUS_SOLD], true)) {
            $status = 'all';
        }

        // Resolve active category tab from slug (preferred) or numeric ID (backward compatible)
        $activeCategory     = null;
        $activeCategorySlug = 'all';
        if ($categoryRaw !== '' && strtolower($categoryRaw) !== 'all') {
            if (isset($catBySlug[strtolower($categoryRaw)])) {
                $activeCategory     = $catBySlug[strtolower($categoryRaw)];
                $activeCategorySlug = (string) $activeCategory['slug'];
            } elseif (is_numeric($categoryRaw) && isset($catById[(int) $categoryRaw])) {
                $activeCategory     = $catById[(int) $categoryRaw];
                $activeCategorySlug = (string) $activeCategory['slug'];
            }
        }

        $builder = $itemModel
            ->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('items.name', $q)
                ->orLike('items.sku', $q)
                ->groupEnd();
        }

        if ($status !== 'all') {
            $builder->where('items.status', $status);
        }

        if ($activeCategory !== null) {
            $builder->where('items.category_id', (int) $activeCategory['id']);
        }

        match ($sort) {
            'price_asc'  => $builder->orderBy('items.price', 'ASC')->orderBy('items.id', 'DESC'),
            'price_desc' => $builder->orderBy('items.price', 'DESC')->orderBy('items.id', 'DESC'),
            'name_asc'   => $builder->orderBy('items.name', 'ASC')->orderBy('items.id', 'ASC'),
            default      => $builder->orderBy('items.id', 'DESC'),
        };

        $items = $builder->paginate(self::PER_PAGE);

        // Identify items referenced in orders (for UI delete-button state)
        $orderedItemIds = [];
        if ($items !== []) {
            $ids = array_map(static fn (array $r): int => (int) $r['id'], $items);
            $ord = model(OrderItemModel::class)
                ->select('item_id')
                ->whereIn('item_id', $ids)
                ->groupBy('item_id')
                ->findAll();
            foreach ($ord as $row) {
                $orderedItemIds[(int) $row['item_id']] = true;
            }
        }

        return view('admin/products', [
            'title'            => 'Products (1-of-1) — PocketThrift Admin',
            'activeAdminNav'   => 'products',
            'stats'            => $this->getAdminStats(),
            'items'            => $items,
            'pager'            => $itemModel->pager,
            'categories'       => $categories,
            'allCounts'        => $allCounts,
            'activeCategory'   => $activeCategory,
            'categoryRulesMap' => ItemModel::buildCategoryRulesMap($categories),
            'orderedItemIds'   => $orderedItemIds,
            'suggestedSku'     => $this->suggestNextSku(),
            'filters'          => [
                'q'        => $q,
                'status'   => $status,
                'category' => $activeCategorySlug,
                'sort'     => $sort,
                'page'     => max(1, (int) ($this->request->getGet('page') ?? 1)),
            ],
        ]);
    }

    public function showJson(int $id): ResponseInterface
    {
        $item = model(ItemModel::class)
            ->select('items.*, categories.slug AS category_slug, categories.name AS category_name')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->where('items.id', $id)
            ->first();

        if (! $item) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Produk tidak ditemukan.',
                'csrf'    => csrf_hash(),
            ]);
        }

        $inOrderCount = model(OrderItemModel::class)->where('item_id', $id)->countAllResults();
        $isLocked     = in_array((string) $item['status'], [ItemModel::STATUS_BOOKED, ItemModel::STATUS_SOLD], true);

        $extraImages = [];
        if (! empty($item['extra_images'])) {
            $decoded = json_decode((string) $item['extra_images'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $p) {
                    if (is_string($p) && $p !== '') {
                        $extraImages[] = [
                            'path' => $p,
                            'url'  => item_image_url($p),
                        ];
                    }
                }
            }
        }

        $item['front_url']    = item_image_url($item['image_front'] ?? null);
        $item['hover_url']    = ! empty($item['image_hover']) ? item_image_url($item['image_hover']) : '';
        $item['extra_list']   = $extraImages;
        $item['in_order']     = $inOrderCount > 0;
        $item['is_locked']    = $isLocked;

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
            return $this->respondDeleteResult(false, 'Produk tidak ditemukan.', 404);
        }

        if ((string) $item['status'] === ItemModel::STATUS_BOOKED) {
            return $this->respondDeleteResult(
                false,
                'Barang "' . $item['name'] . '" sedang dikunci (booked) dalam sesi checkout dan tidak bisa dihapus.',
                409
            );
        }

        $inOrderCount = model(OrderItemModel::class)->where('item_id', $id)->countAllResults();
        if ($inOrderCount > 0) {
            return $this->respondDeleteResult(
                false,
                'Barang "' . $item['name'] . '" tidak dapat dihapus karena tercatat di riwayat pesanan. Simpan sebagai arsip barang terjual.',
                409
            );
        }

        $filesToDelete = $this->collectItemImagePaths($item);
        $itemModel->delete($id);

        foreach ($filesToDelete as $relPath) {
            $this->deletePublicUploadIfOwned($relPath);
        }

        return $this->respondDeleteResult(true, 'Barang "' . $item['name'] . '" berhasil dihapus.');
    }

    private function saveProduct(?int $id): ResponseInterface|RedirectResponse
    {
        $isEdit    = $id !== null;
        $itemModel = model(ItemModel::class);
        $existing  = null;

        if ($isEdit) {
            $existing = $itemModel->find($id);
            if (! $existing) {
                return $this->respondFormResult(false, 'Produk tidak ditemukan.', [], 404);
            }
        }

        $isLockedItem = $isEdit && in_array((string) $existing['status'], [ItemModel::STATUS_BOOKED, ItemModel::STATUS_SOLD], true);
        $inOrderCount = $isEdit ? model(OrderItemModel::class)->where('item_id', $id)->countAllResults() : 0;

        $errors = [];

        // Validate common non-critical fields (allowed even for booked/sold items)
        $name = trim((string) $this->request->getPost('name'));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            $errors['name'] = 'Nama produk wajib diisi (2–160 karakter).';
        }

        $description = trim((string) $this->request->getPost('description'));
        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi maksimal 2.000 karakter.';
        }

        // Validate images (front required on create, hover optional, extras max 4 total)
        $frontFile    = $this->request->getFile('image_front');
        $hoverFile    = $this->request->getFile('image_hover');
        $extraList    = $this->request->getFileMultiple('extra_images') ?? [];
        $removeExtras = $this->request->getPost('remove_extra_images') ?? [];
        if (! is_array($removeExtras)) {
            $removeExtras = [];
        }

        if (! $isEdit && (! $frontFile || $frontFile->getError() === UPLOAD_ERR_NO_FILE)) {
            $errors['image_front'] = 'Foto depan wajib diunggah.';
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

        $existingExtras = [];
        if ($isEdit && ! empty($existing['extra_images'])) {
            $decoded = json_decode((string) $existing['extra_images'], true);
            if (is_array($decoded)) {
                $existingExtras = array_values(array_filter($decoded, 'is_string'));
            }
        }

        $keptExtras = array_values(array_filter(
            $existingExtras,
            static fn (string $path): bool => ! in_array($path, $removeExtras, true)
        ));

        $validNewExtras = [];
        foreach ($extraList as $extraFile) {
            if (! $extraFile || $extraFile->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($msg = $this->validateImageFile($extraFile)) {
                $errors['extra_images'] = $msg;
                break;
            }
            $validNewExtras[] = $extraFile;
        }

        if (! isset($errors['extra_images']) && (count($keptExtras) + count($validNewExtras)) > self::MAX_EXTRA_IMAGES) {
            $errors['extra_images'] = 'Foto tambahan maksimal ' . self::MAX_EXTRA_IMAGES . ' file.';
        }

        // Critical fields (only validated & updated when item is NOT booked/sold)
        $categoryId   = (int) ($existing['category_id'] ?? 0);
        $sku          = (string) ($existing['sku'] ?? '');
        $style        = (string) ($existing['style'] ?? '');
        $garmentType  = (string) ($existing['garment_type'] ?? '');
        $size         = (string) ($existing['size'] ?? '');
        $price        = (int) ($existing['price'] ?? 0);
        $chestVal     = $existing['measure_chest_cm'] ?? null;
        $lengthVal    = $existing['measure_length_cm'] ?? null;
        $shoulderVal  = $existing['measure_shoulder_cm'] ?? null;
        $condGrade    = (string) ($existing['condition_grade'] ?? 'great');
        $condNote     = (string) ($existing['condition_note'] ?? '');

        if (! $isLockedItem) {
            // 1. Category (required & must exist in DB)
            $categoryId  = (int) $this->request->getPost('category_id');
            $categoryRow = $categoryId > 0 ? model(CategoryModel::class)->find($categoryId) : null;
            if (! $categoryRow) {
                $errors['category_id'] = 'Pilih kategori yang valid.';
            }

            $rule = $categoryRow
                ? ItemModel::getCategoryRule((string) $categoryRow['slug'])
                : ItemModel::GENERIC_CATEGORY_RULE;

            // 2. SKU (auto-suggest next PT-#### if empty)
            $rawSku = strtoupper(trim((string) $this->request->getPost('sku')));
            $sku    = $rawSku !== '' ? $rawSku : ($existing['sku'] ?? $this->suggestNextSku());
            if (mb_strlen($sku) > 32) {
                $errors['sku'] = 'SKU maksimal 32 karakter.';
            } else {
                $skuDup = $itemModel->where('sku', $sku);
                if ($isEdit) {
                    $skuDup->where('id !=', $id);
                }
                if ($skuDup->first()) {
                    $errors['sku'] = 'SKU "' . $sku . '" sudah digunakan.';
                }
            }

            // 3. Style
            $style = trim((string) $this->request->getPost('style'));
            if (! array_key_exists($style, ItemModel::STYLES)) {
                $errors['style'] = 'Pilih gaya (style) yang valid.';
            }

            // 4. Garment type (enforced per category!)
            $garmentType = trim((string) $this->request->getPost('garment_type'));
            if ($categoryRow && ! in_array($garmentType, $rule['garment_types'], true)) {
                $errors['garment_type'] = 'Jenis pakaian "' . $garmentType . '" tidak sesuai untuk kategori ' . $categoryRow['name'] . '.';
            } elseif ($garmentType === '') {
                $errors['garment_type'] = 'Jenis pakaian wajib dipilih.';
            }

            // 5. Size (enforced per category!)
            $rawSize    = trim((string) $this->request->getPost('size'));
            $customSize = trim((string) $this->request->getPost('size_custom'));
            $size       = ($rawSize === '__custom__' && $customSize !== '') ? $customSize : $rawSize;

            if ($size === '' || $size === '__custom__') {
                $errors['size'] = 'Ukuran wajib diisi.';
            } elseif (mb_strlen($size) > 30) {
                $errors['size'] = 'Ukuran maksimal 30 karakter.';
            } elseif ($categoryRow && ! $rule['allow_custom_size'] && ! in_array($size, $rule['sizes'], true)) {
                $errors['size'] = 'Ukuran "' . $size . '" tidak sesuai untuk kategori ' . $categoryRow['name'] . '.';
            }

            // 6. Price (integer Rupiah >= 1000; strip digits only check)
            $rawPrice = trim((string) $this->request->getPost('price'));
            if ($rawPrice === '' || preg_match('/^\d+$/', $rawPrice) !== 1) {
                $errors['price'] = 'Harga harus berupa angka Rupiah bulat tanpa tanda baca.';
            } else {
                $price = (int) $rawPrice;
                if ($price < 1000) {
                    $errors['price'] = 'Harga minimal Rp 1.000.';
                }
            }

            // 7. Measurements (reset any field that does not apply to the chosen category)
            $allowedMeasures = $rule['measurements'] ?? [];
            $chestVal        = array_key_exists('chest', $allowedMeasures) ? $this->parseOptionalMeasurement('measure_chest_cm', $errors) : null;
            $lengthVal       = array_key_exists('length', $allowedMeasures) ? $this->parseOptionalMeasurement('measure_length_cm', $errors) : null;
            $shoulderVal     = array_key_exists('shoulder', $allowedMeasures) ? $this->parseOptionalMeasurement('measure_shoulder_cm', $errors) : null;

            // 8. Condition grade & note
            $condGrade = trim((string) $this->request->getPost('condition_grade'));
            if (! array_key_exists($condGrade, ItemModel::CONDITION_LABELS)) {
                $errors['condition_grade'] = 'Pilih kondisi barang yang valid.';
            }

            $condNote = trim((string) $this->request->getPost('condition_note'));
            if (mb_strlen($condNote) < 3) {
                $errors['condition_note'] = 'Catatan kondisi kurator wajib diisi (minimal 3 karakter).';
            }
        }

        if ($errors !== []) {
            return $this->respondFormResult(false, 'Periksa kembali isian yang ditandai merah.', $errors, 422);
        }

        // Slug rule: unique from name; renaming updates slug ONLY if item has never been ordered
        if ($isEdit && $inOrderCount > 0) {
            $slug = (string) $existing['slug'];
        } elseif ($isEdit && $name === (string) $existing['name']) {
            $slug = (string) $existing['slug'];
        } else {
            $slug = $this->generateUniqueSlug($name, $id);
        }

        // Store uploaded images with random names + MIME-based extension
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

        // Delete removed existing extra photos from disk
        if ($isEdit && $removeExtras !== []) {
            foreach ($existingExtras as $oldPath) {
                if (in_array($oldPath, $removeExtras, true)) {
                    $this->deletePublicUploadIfOwned($oldPath);
                }
            }
        }

        $finalExtras = $keptExtras;
        foreach ($validNewExtras as $extraFile) {
            $finalExtras[] = $this->storeUploadedItemImage($extraFile);
        }

        // Never update styling_tips (column kept intact in DB for existing rows)
        if ($isLockedItem) {
            $data = [
                'name'         => $name,
                'slug'         => $slug,
                'description'  => $description !== '' ? $description : null,
                'image_front'  => $imageFrontPath,
                'image_hover'  => $imageHoverPath,
                'extra_images' => json_encode(array_values($finalExtras)),
            ];
            $itemModel->skipValidation(true)->update($id, $data);

            return $this->respondFormResult(
                true,
                'Info non-kritis barang "' . $name . '" diperbarui (harga, ukuran, dan kategori tetap terkunci).'
            );
        }

        $data = [
            'category_id'         => $categoryId,
            'sku'                 => $sku,
            'slug'                => $slug,
            'name'                => $name,
            'description'         => $description !== '' ? $description : null,
            'style'               => $style,
            'garment_type'        => $garmentType,
            'size'                => $size,
            'price'               => $price,
            'measure_chest_cm'    => $chestVal,
            'measure_length_cm'   => $lengthVal,
            'measure_shoulder_cm' => $shoulderVal,
            'condition_grade'     => $condGrade,
            'condition_note'      => $condNote,
            'image_front'         => $imageFrontPath,
            'image_hover'         => $imageHoverPath,
            'extra_images'        => json_encode(array_values($finalExtras)),
        ];

        if (! $isEdit) {
            // Admins can never manually set status to booked or sold
            $data['status'] = ItemModel::STATUS_AVAILABLE;
            $itemModel->skipValidation(true)->insert($data);

            return $this->respondFormResult(true, 'Barang "' . $name . '" berhasil ditambahkan (1 stok tersedia).');
        }

        $itemModel->skipValidation(true)->update($id, $data);

        return $this->respondFormResult(true, 'Barang "' . $name . '" berhasil diperbarui.');
    }

    /**
     * @param array<string, string> $errors
     */
    private function parseOptionalMeasurement(string $field, array &$errors): ?int
    {
        $raw = trim((string) ($this->request->getPost($field) ?? ''));
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d+$/', $raw) !== 1) {
            $errors[$field] = 'Ukuran (cm) harus berupa angka bulat.';

            return null;
        }
        $val = (int) $raw;
        if ($val < 1 || $val > 299) {
            $errors[$field] = 'Ukuran (cm) harus antara 1 sampai 299.';

            return null;
        }

        return $val;
    }

    private function validateImageFile(UploadedFile $file): ?string
    {
        $tmpPath    = $file->getTempName();
        $isUploaded = $file->isValid() && ! $file->hasMoved();
        if (! $isUploaded && ENVIRONMENT === 'testing' && $file->getError() === UPLOAD_ERR_OK && is_file($tmpPath)) {
            $isUploaded = true;
        }
        if (! $isUploaded) {
            return 'File gambar tidak valid.';
        }
        if ($file->getSize() > self::MAX_IMAGE_BYTES) {
            return 'Ukuran gambar maksimal 2 MB per file.';
        }

        $mime = $this->detectRealImageMime($tmpPath, $file->getMimeType());
        if (! array_key_exists($mime, self::ALLOWED_MIME_EXT)) {
            return 'Format gambar harus JPG, PNG, atau WEBP asli.';
        }

        $imgInfo = @getimagesize($tmpPath);
        if (! is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return 'File bukan gambar yang valid.';
        }

        return null;
    }

    private function detectRealImageMime(string $tmpPath, string $fallback): string
    {
        if (is_file($tmpPath) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return strtolower($detected);
                }
            }
        }

        return strtolower($fallback);
    }

    private function storeUploadedItemImage(UploadedFile $file): string
    {
        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'items';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Never trust client filename or extension — derive extension from real detected MIME type
        $mime       = $this->detectRealImageMime($file->getTempName(), $file->getMimeType());
        $ext        = self::ALLOWED_MIME_EXT[$mime] ?? 'jpg';
        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;

        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $randomName;
        if ($file->isValid()) {
            $file->move($uploadDir, $randomName);
        } elseif (ENVIRONMENT === 'testing' && is_file($file->getTempName())) {
            copy($file->getTempName(), $targetPath);
        } else {
            throw new \RuntimeException('File gambar tidak valid untuk dipindahkan.');
        }

        (new ImageService())->resizeToMaxLongSide($targetPath, ImageService::MAX_LONG_SIDE);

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

    private function buildReturnUrl(): string
    {
        $returnTo = trim((string) ($this->request->getPost('return_to') ?? ''));
        if ($returnTo !== '' && str_starts_with($returnTo, '/admin/products') && ! str_starts_with($returnTo, '//')) {
            return $returnTo;
        }

        return '/admin/products';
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
            return redirect()->to($this->buildReturnUrl())->with('success', $message);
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

        return redirect()->to($this->buildReturnUrl())->with($ok ? 'success' : 'error', $message);
    }
}
