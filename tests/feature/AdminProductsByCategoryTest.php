<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminModel;
use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AdminProductsByCategoryTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->tempFiles = [];
        $_FILES          = [];
        service('superglobals')->setFilesArray([]);
        parent::tearDown();
    }

    private function createAdminSession(string $username = 'prod_admin'): array
    {
        $id = (int) model(AdminModel::class)->insert([
            'username'        => $username,
            'name'            => 'Product Admin',
            'password_hash'   => password_hash('StrongProdPass123!', PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
        ], true);

        $now = time();

        return [
            AdminAuthService::SESSION_KEY => [
                'id'            => $id,
                'username'      => $username,
                'name'          => 'Product Admin',
                'logged_in_at'  => $now,
                'last_activity' => $now,
            ],
        ];
    }

    private function makeTempPng(int $width = 40, int $height = 40): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pt_test_' . bin2hex(random_bytes(6)) . '.png';
        $img  = imagecreatetruecolor($width, $height);
        $bg   = imagecolorallocate($img, 137, 207, 240);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        imagepng($img, $path);
        imagedestroy($img);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function setUploadedFile(string $field, string $tmpPath, string $clientName, string $clientMime, int $error = UPLOAD_ERR_OK, ?int $size = null): void
    {
        $entry = [
            'name'     => $clientName,
            'type'     => $clientMime,
            'tmp_name' => $tmpPath,
            'error'    => $error,
            'size'     => $size ?? (is_file($tmpPath) ? (int) filesize($tmpPath) : 0),
        ];
        $_FILES[$field] = $entry;
        service('superglobals')->setFilesArray($_FILES);
    }

    private function clearUploadedFiles(): void
    {
        $_FILES = [];
        service('superglobals')->setFilesArray([]);
    }

    private function trackUploadedItemFiles(?array $item): void
    {
        if (! $item) {
            return;
        }
        foreach (['image_front', 'image_hover'] as $col) {
            if (! empty($item[$col]) && str_starts_with((string) $item[$col], 'uploads/items/')) {
                $this->tempFiles[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, (string) $item[$col]);
            }
        }
    }

    public function testCategoryTabsCountsAndEmptyState(): void
    {
        $adminSession = $this->createAdminSession('tabs_admin');

        // "Semua" tab shows Category column and all 4 seeded categories
        $allRes = $this->withSession($adminSession)->get('/admin/products');
        $allRes->assertStatus(200);
        $allHtml = $allRes->response()->getBody();
        $this->assertStringContainsString('Semua', $allHtml);
        $this->assertStringContainsString('data-category-tab="women"', $allHtml);
        $this->assertStringContainsString('data-category-tab="men"', $allHtml);
        $this->assertStringContainsString('data-category-tab="kids"', $allHtml);
        $this->assertStringContainsString('data-category-tab="accessories-bags"', $allHtml);
        $this->assertStringContainsString('Kategori &amp; Gaya', $allHtml);
        $this->assertStringContainsString('avail ·', $allHtml);

        // Single category tab hides Category column
        $kidsRes = $this->withSession($adminSession)->get('/admin/products?category=kids');
        $kidsRes->assertStatus(200);
        $kidsHtml = $kidsRes->response()->getBody();
        $this->assertStringContainsString('Produk Kategori: Kids', $kidsHtml);
        $this->assertStringNotContainsString('Kategori &amp; Gaya', $kidsHtml);
        $this->assertStringContainsString('Kids Mini Streetwear Hoodie', $kidsHtml);
        $this->assertStringNotContainsString('item/deconstructed-plaid-shacket', $kidsHtml);

        // Create empty category -> verify tab appears and empty state shows CTA
        $this->withSession($adminSession)->post('/admin/categories', [
            csrf_token() => csrf_hash(),
            'name'       => 'Footwear Vintage',
        ])->assertRedirectTo('/admin/categories');

        $newCat = model(CategoryModel::class)->where('slug', 'footwear-vintage')->first();
        $this->assertNotNull($newCat);

        $emptyTabRes = $this->withSession($adminSession)->get('/admin/products?category=footwear-vintage');
        $emptyTabRes->assertStatus(200);
        $emptyHtml = $emptyTabRes->response()->getBody();
        $this->assertStringContainsString('Belum ada barang di kategori', $emptyHtml);
        $this->assertStringContainsString('Footwear Vintage', $emptyHtml);
        $this->assertStringContainsString('Tambah barang di Footwear Vintage', $emptyHtml);
    }

    public function testCreateAndCrossCategoryValidationAndPriceAndSkuRules(): void
    {
        $adminSession = $this->createAdminSession('create_admin');
        $catModel     = model(CategoryModel::class);
        $kidsCat      = $catModel->findBySlug('kids');
        $menCat       = $catModel->findBySlug('men');
        $accCat       = $catModel->findBySlug('accessories-bags');

        // 1. Valid Kids product (age size 6-7Y, chest & length)
        $png1 = $this->makeTempPng();
        $this->setUploadedFile('image_front', $png1, 'kids-tee.png', 'image/png');
        $okKids = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'       => (int) $kidsCat['id'],
                'name'              => 'Kids Graphic Tee Unique',
                'sku'               => 'PT-8001',
                'style'             => 'y2k',
                'garment_type'      => 'Tops & Boleros',
                'size'              => '6-7Y',
                'price'             => '95000',
                'measure_chest_cm'  => '38',
                'measure_length_cm' => '48',
                'measure_shoulder_cm' => '32', // must be ignored/nulled for Kids
                'condition_grade'   => 'pristine',
                'condition_note'    => 'Kondisi mulus tanpa noda.',
            ]);
        $this->assertSame(200, $okKids->response()->getStatusCode(), (string) $okKids->getJSON());
        $kidsItem = model(ItemModel::class)->where('sku', 'PT-8001')->first();
        $this->trackUploadedItemFiles($kidsItem);
        $this->assertNotNull($kidsItem);
        $this->assertSame('6-7Y', $kidsItem['size']);
        $this->assertNull($kidsItem['measure_shoulder_cm']);
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $kidsItem['status']);
        $this->clearUploadedFiles();

        // 2. Reject invalid size for Kids ("M" belongs to Women/Men, not Kids)
        $png2 = $this->makeTempPng();
        $this->setUploadedFile('image_front', $png2, 'bad.png', 'image/png');
        $badSize = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $kidsCat['id'],
                'name'            => 'Bad Size Kids Item',
                'sku'             => 'PT-8002',
                'style'           => 'y2k',
                'garment_type'    => 'Tops & Boleros',
                'size'            => 'M',
                'price'           => '100000',
                'condition_grade' => 'great',
                'condition_note'  => 'Catatan kondisi valid.',
            ]);
        $badSize->assertStatus(422);
        $badSizeJson = json_decode($badSize->getJSON(), true);
        $this->assertArrayHasKey('size', $badSizeJson['errors']);
        $this->clearUploadedFiles();

        // 3. Reject cross-category garment type ("Parachute Skirts" not allowed in Men)
        $png3 = $this->makeTempPng();
        $this->setUploadedFile('image_front', $png3, 'bad2.png', 'image/png');
        $badGarment = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $menCat['id'],
                'name'            => 'Wrong Garment For Men',
                'sku'             => 'PT-8003',
                'style'           => 'oversize',
                'garment_type'    => 'Parachute Skirts',
                'size'            => 'L',
                'price'           => '150000',
                'condition_grade' => 'great',
                'condition_note'  => 'Catatan kondisi valid.',
            ]);
        $badGarment->assertStatus(422);
        $this->assertArrayHasKey('garment_type', json_decode($badGarment->getJSON(), true)['errors']);
        $this->clearUploadedFiles();

        // 4. Price < 1000 & duplicate SKU rejected
        $png4 = $this->makeTempPng();
        $this->setUploadedFile('image_front', $png4, 'bad3.png', 'image/png');
        $badPriceSku = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $accCat['id'],
                'name'            => 'Cheap Dup SKU',
                'sku'             => 'PT-8001',
                'style'           => 'y2k',
                'garment_type'    => 'Bags & Accessories',
                'size'            => 'One Size',
                'price'           => '500',
                'condition_grade' => 'great',
                'condition_note'  => 'Catatan kondisi valid.',
            ]);
        $badPriceSku->assertStatus(422);
        $errs = json_decode($badPriceSku->getJSON(), true)['errors'];
        $this->assertArrayHasKey('price', $errs);
        $this->assertArrayHasKey('sku', $errs);
        $this->clearUploadedFiles();

        // 5. Accessories accepts custom free-text size & generic newly created category works
        $this->withSession($adminSession)->post('/admin/categories', [
            csrf_token() => csrf_hash(),
            'name'       => 'Custom Drops',
        ]);
        $customCat = $catModel->findBySlug('custom-drops');
        $this->assertNotNull($customCat);

        $png5 = $this->makeTempPng();
        $this->setUploadedFile('image_front', $png5, 'acc.png', 'image/png');
        $okCustom = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $customCat['id'],
                'name'            => 'Vintage Silver Ring',
                'sku'             => '', // auto-suggest PT-####
                'style'           => 'y2k',
                'garment_type'    => 'Bags & Accessories',
                'size'            => '__custom__',
                'size_custom'     => 'Ring 7 / 17.3mm',
                'price'           => '125000',
                'condition_grade' => 'pristine',
                'condition_note'  => 'Mulus mengilap.',
            ]);
        $okCustom->assertStatus(200);
        $customItem = model(ItemModel::class)->where('name', 'Vintage Silver Ring')->first();
        $this->trackUploadedItemFiles($customItem);
        $this->assertNotNull($customItem);
        $this->assertSame('Ring 7 / 17.3mm', $customItem['size']);
        $this->assertStringStartsWith('PT-', $customItem['sku']);
    }

    public function testImageValidationRejectsWrongMimeAndOversizedFiles(): void
    {
        $adminSession = $this->createAdminSession('img_admin');
        $womenCat     = model(CategoryModel::class)->findBySlug('women');

        // Fake .jpg containing plain text
        $fakePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fake_' . bin2hex(random_bytes(4)) . '.jpg';
        file_put_contents($fakePath, 'not an actual image payload');
        $this->tempFiles[] = $fakePath;

        $this->setUploadedFile('image_front', $fakePath, 'evil.jpg', 'image/jpeg');
        $badMime = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $womenCat['id'],
                'name'            => 'Fake Image Item',
                'style'           => 'girly',
                'garment_type'    => 'Tops & Boleros',
                'size'            => 'S',
                'price'           => '120000',
                'condition_grade' => 'great',
                'condition_note'  => 'Catatan kondisi valid.',
            ]);
        $badMime->assertStatus(422);
        $badMimeErrs = json_decode($badMime->getJSON(), true)['errors'];
        $this->assertStringContainsString('JPG, PNG, atau WEBP', $badMimeErrs['image_front'] ?? '');
        $this->clearUploadedFiles();

        // Oversized (> 2 MB)
        $bigPng = $this->makeTempPng();
        $this->setUploadedFile('image_front', $bigPng, 'huge.png', 'image/png', UPLOAD_ERR_OK, 3 * 1024 * 1024);
        $tooBig = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products', [
                'category_id'     => (int) $womenCat['id'],
                'name'            => 'Huge Image Item',
                'style'           => 'girly',
                'garment_type'    => 'Tops & Boleros',
                'size'            => 'S',
                'price'           => '120000',
                'condition_grade' => 'great',
                'condition_note'  => 'Catatan kondisi valid.',
            ]);
        $tooBig->assertStatus(422);
        $tooBigErrs = json_decode($tooBig->getJSON(), true)['errors'];
        $this->assertStringContainsString('2 MB', $tooBigErrs['image_front'] ?? '');
    }

    public function testLockedEditSlugPersistenceDeleteGuardsAndFileCleanup(): void
    {
        $adminSession = $this->createAdminSession('guard_admin');
        $womenCat     = model(CategoryModel::class)->findBySlug('women');

        // Create a free item with real uploaded file in public/uploads/items/
        $freeFilename = 'test_free_' . bin2hex(random_bytes(6)) . '.png';
        $freeFullPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'items' . DIRECTORY_SEPARATOR . $freeFilename;
        if (! is_dir(dirname($freeFullPath))) {
            mkdir(dirname($freeFullPath), 0755, true);
        }
        copy($this->makeTempPng(), $freeFullPath);
        $this->tempFiles[] = $freeFullPath;

        $freeItemId = (int) model(ItemModel::class)->insert([
            'category_id'     => (int) $womenCat['id'],
            'sku'             => 'PT-9100',
            'slug'            => 'free-deletable-piece',
            'name'            => 'Free Deletable Piece',
            'style'           => 'y2k',
            'garment_type'    => 'Tops & Boleros',
            'size'            => 'M',
            'price'           => 150000,
            'condition_grade' => 'great',
            'condition_note'  => 'Siap dijual.',
            'image_front'     => 'uploads/items/' . $freeFilename,
            'status'          => ItemModel::STATUS_AVAILABLE,
        ], true);

        // Booked item -> delete refused (409)
        $bookedItem = model(ItemModel::class)->where('status', ItemModel::STATUS_BOOKED)->first();
        if (! $bookedItem) {
            $bookedId = (int) model(ItemModel::class)->insert([
                'category_id'     => (int) $womenCat['id'],
                'sku'             => 'PT-9101',
                'slug'            => 'booked-guard-piece',
                'name'            => 'Booked Guard Piece',
                'style'           => 'y2k',
                'garment_type'    => 'Tops & Boleros',
                'size'            => 'M',
                'price'           => 150000,
                'condition_grade' => 'great',
                'condition_note'  => 'Sedang dibooking.',
                'image_front'     => 'assets/images/placeholder-item.svg',
                'status'          => ItemModel::STATUS_BOOKED,
            ], true);
            $bookedItem = model(ItemModel::class)->find($bookedId);
        }

        $delBooked = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products/' . (int) $bookedItem['id'] . '/delete');
        $delBooked->assertStatus(409);

        // Ordered (sold) item -> delete refused (409), critical fields locked, slug unchanged on rename
        $buyerId = (int) model(UserModel::class)->insert([
            'google_id' => null,
            'name'      => 'Buyer A3',
            'email'     => 'buyera3@example.com',
            'role'      => UserModel::ROLE_BUYER,
        ], true);

        $soldId = (int) model(ItemModel::class)->insert([
            'category_id'     => (int) $womenCat['id'],
            'sku'             => 'PT-9102',
            'slug'            => 'ordered-locked-piece',
            'name'            => 'Ordered Locked Piece',
            'style'           => 'y2k',
            'garment_type'    => 'Tops & Boleros',
            'size'            => 'S',
            'price'           => 200000,
            'condition_grade' => 'great',
            'condition_note'  => 'Sudah laku.',
            'image_front'     => 'assets/images/placeholder-item.svg',
            'status'          => ItemModel::STATUS_SOLD,
        ], true);

        $orderId = (int) model(OrderModel::class)->insert([
            'order_number'    => 'PKT-A3-0001',
            'user_id'         => $buyerId,
            'status'          => OrderModel::STATUS_COMPLETED,
            'recipient_name'  => 'Buyer A3',
            'recipient_phone' => '081234567890',
            'address'         => 'Jl. Test 1',
            'province'        => 'DKI Jakarta',
            'city'            => 'Jakarta Selatan',
            'postal_code'     => '12190',
            'subtotal'        => 200000,
            'shipping_fee'    => 18000,
            'total'           => 218000,
            'expires_at'      => date('Y-m-d H:i:s'),
        ], true);

        model(OrderItemModel::class)->insert([
            'order_id'  => $orderId,
            'item_id'   => $soldId,
            'item_name' => 'Ordered Locked Piece',
            'price'     => 200000,
        ]);

        // Attempt delete on ordered item -> 409
        $delOrdered = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products/' . $soldId . '/delete');
        $delOrdered->assertStatus(409);

        // Attempt editing sold item -> name & description update, price & size & slug remain locked!
        $editSold = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products/' . $soldId . '/update', [
                'name'        => 'Ordered Renamed Piece',
                'description' => 'Updated note',
                'price'       => '999000',
                'size'        => 'XL',
            ]);
        $editSold->assertStatus(200);
        $freshSold = model(ItemModel::class)->find($soldId);
        $this->assertSame('Ordered Renamed Piece', $freshSold['name']);
        $this->assertSame('Updated note', $freshSold['description']);
        $this->assertSame(200000, (int) $freshSold['price']);
        $this->assertSame('S', $freshSold['size']);
        $this->assertSame('ordered-locked-piece', $freshSold['slug']);

        // Delete free item -> row removed AND uploaded file cleaned from disk
        $this->assertFileExists($freeFullPath);
        $delFree = $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/admin/products/' . $freeItemId . '/delete');
        $delFree->assertStatus(200);
        $this->assertNull(model(ItemModel::class)->find($freeItemId));
        $this->assertFileDoesNotExist($freeFullPath);

        // Deleting category with items is blocked
        $this->withSession($adminSession)->post('/admin/categories/' . (int) $womenCat['id'] . '/delete', [
            csrf_token() => csrf_hash(),
        ]);
        $this->assertNotNull(model(CategoryModel::class)->find((int) $womenCat['id']));
    }

    public function testGuestsAndBuyersRedirectedFromProductAndCategoryRoutes(): void
    {
        $buyerSession = [
            'user' => [
                'id'    => 123,
                'name'  => 'Buyer',
                'email' => 'buyer@example.com',
                'role'  => UserModel::ROLE_BUYER,
            ],
        ];

        $this->get('/admin/products')->assertRedirectTo('/admin/login');
        $this->get('/admin/categories')->assertRedirectTo('/admin/login');
        $this->withSession($buyerSession)->get('/admin/products')->assertRedirectTo('/admin/login');
        $this->withSession($buyerSession)->get('/admin/categories')->assertRedirectTo('/admin/login');
    }
}
