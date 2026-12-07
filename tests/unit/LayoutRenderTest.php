<?php

use App\Controllers\ItemController;
use App\Models\ItemModel;
use CodeIgniter\Test\CIUnitTestCase;

final class LayoutRenderTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['currency', 'url']);
    }

    public function testHomeViewRendersAllSections(): void
    {
        $sampleItem = $this->makeSampleItem();

        $html = view('pages/home', [
            'title'       => 'PocketThrift — Home',
            'activeNav'   => 'home',
            'categoryMap' => [
                'women' => ['available_count' => 6],
                'men'   => ['available_count' => 4],
                'kids'  => ['available_count' => 2],
            ],
            'priceCounts' => [
                'under100' => 2,
                '100-200'  => 5,
                '200-350'  => 3,
                'over350'  => 2,
            ],
            'freshDrops'   => [$sampleItem],
            'statusCounts' => ['total' => 16, 'available' => 12, 'booked' => 1, 'sold' => 3],
        ]);

        $this->assertStringContainsString('Curated Thrift.', $html);
        $this->assertStringContainsString('Shop by Category', $html);
        $this->assertStringContainsString('Shop by Style', $html);
        $this->assertStringContainsString('Shop by Price', $html);
        $this->assertStringContainsString('Fresh Drops', $html);
        $this->assertStringContainsString('How One-of-One Stock Works at PocketThrift', $html);
        $this->assertStringContainsString('6 Available Units', $html);
    }

    public function testCatalogViewRendersFiltersAndEmptyState(): void
    {
        $filters = ItemModel::sanitizeFilters(['style' => 'y2k', 'price' => 'under100']);

        $html = view('pages/catalog', [
            'title'        => 'Catalog — PocketThrift',
            'activeNav'    => 'catalog',
            'searchTerm'   => '',
            'filters'      => $filters,
            'items'        => [],
            'totalCount'   => 0,
            'hasMore'      => false,
            'statusCounts' => ['available' => 12, 'booked' => 1, 'sold' => 3, 'total' => 16],
        ]);

        $this->assertStringContainsString('All Catalog Vault', $html);
        $this->assertStringContainsString('No Matching 1-of-1 Pieces Found', $html);
        $this->assertStringContainsString('btn-load-more', $html);
    }

    public function testItemDetailViewRendersMeasurementsStylingAndRecommendations(): void
    {
        $item       = $this->makeSampleItem();
        $controller = new ItemController();

        $parseMethod = new ReflectionMethod(ItemController::class, 'parseStylingTips');
        $parseMethod->setAccessible(true);
        $stylingCards = $parseMethod->invoke($controller, $item['styling_tips']);

        $this->assertCount(3, $stylingCards);
        $this->assertSame('Look One', $stylingCards[0]['title']);

        $html = view('pages/item_detail', [
            'title'        => $item['name'],
            'activeNav'    => 'catalog',
            'item'         => $item,
            'gallery'      => [['url' => item_image_url($item['image_front']), 'label' => '01 Front']],
            'stylingCards' => $stylingCards,
            'relatedItems' => [$this->makeSampleItem(['id' => 2, 'slug' => 'tactical-cargo', 'status' => 'booked'])],
        ]);

        $this->assertStringContainsString('LD 124', $html);
        $this->assertStringContainsString('Add to Bag', $html);
        $this->assertStringContainsString('Checkout Now', $html);
        $this->assertStringContainsString('Styling Notes &amp; Outfit Ideas', $html);
        $this->assertStringContainsString('You May Also Like', $html);
        $this->assertStringContainsString('data-item-id="1"', $html);
    }

    public function testSoldProductCardAndNotFoundPageRender(): void
    {
        $soldItem = $this->makeSampleItem([
            'id'     => 5,
            'slug'   => 'metallic-moon-bag',
            'name'   => 'Futuristic Metallic Moon Bag',
            'price'  => 235000,
            'status' => 'sold',
        ]);

        $cardHtml = view('partials/product_card', ['item' => $soldItem]);
        $this->assertStringContainsString('ADOPTED / SOLD', $cardHtml);
        $this->assertStringContainsString('Rp 235.000', $cardHtml);

        $notFoundHtml = view('pages/not_found', [
            'title'         => '404 — PocketThrift',
            'activeNav'     => '',
            'requestedSlug' => 'missing-piece',
        ]);
        $this->assertStringContainsString('Piece Not Found in Archive', $notFoundHtml);
        $this->assertStringContainsString('missing-piece', $notFoundHtml);
    }

    private function makeSampleItem(array $overrides = []): array
    {
        return array_merge([
            'id'                  => 1,
            'category_id'         => 2,
            'category_name'       => 'Men',
            'category_slug'       => 'men',
            'sku'                 => 'PT-0001',
            'slug'                => 'deconstructed-plaid-shacket',
            'name'                => 'Deconstructed Plaid Shacket',
            'description'         => 'Raw distressed hem, oversized Japanese tartan cut.',
            'style'               => 'oversize',
            'garment_type'        => 'Outerwear & Shackets',
            'size'                => 'L',
            'price'               => 340000,
            'measure_chest_cm'    => 62,
            'measure_length_cm'   => 74,
            'measure_shoulder_cm' => 54,
            'condition_grade'     => 'great',
            'condition_note'      => 'Sanitized vintage cotton.',
            'styling_tips'        => "Look One :: Pair with cargo pants.\nLook Two :: Layer over mesh.\nLook Three :: Add silver choker.\nLook Four :: Ignored fourth.",
            'image_front'         => 'assets/images/placeholder-item.svg',
            'image_hover'         => 'assets/images/placeholder-item.svg',
            'status'              => 'available',
        ], $overrides);
    }
}
