<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\ItemModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class ItemModelFilterIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testIndividualFiltersAndCombinations(): void
    {
        $model = model(ItemModel::class);

        // Department category
        $women = $model->getCatalogPage(['category' => 'women']);
        $this->assertGreaterThan(0, $women['total']);
        foreach ($women['items'] as $row) {
            $this->assertSame('women', $row['category_slug']);
        }

        // Garment type category (legacy category param)
        $outerwear = $model->getCatalogPage(['category' => 'outerwear']);
        $this->assertGreaterThan(0, $outerwear['total']);
        foreach ($outerwear['items'] as $row) {
            $this->assertSame('Outerwear & Shackets', $row['garment_type']);
        }

        // Department collection + independent garment_type combined (e.g., Wanita + Baju & Atasan)
        $womenTops = $model->getCatalogPage(['category' => 'women', 'garment_type' => 'tops']);
        $this->assertGreaterThan(0, $womenTops['total']);
        foreach ($womenTops['items'] as $row) {
            $this->assertSame('women', $row['category_slug']);
            $this->assertSame('Tops & Boleros', $row['garment_type']);
        }

        // Adopted archive shortcut
        $adopted = $model->getCatalogPage(['category' => 'adopted']);
        $this->assertSame(3, $adopted['total']);
        foreach ($adopted['items'] as $row) {
            $this->assertSame(ItemModel::STATUS_SOLD, $row['status']);
        }

        // Style filter
        $y2k = $model->getCatalogPage(['style' => 'y2k']);
        $this->assertGreaterThan(0, $y2k['total']);
        foreach ($y2k['items'] as $row) {
            $this->assertSame(ItemModel::STYLE_Y2K, $row['style']);
        }

        // All 4 price buckets
        foreach ([
            'under100' => static fn (int $p): bool => $p < 100000,
            '100-200'  => static fn (int $p): bool => $p >= 100000 && $p <= 200000,
            '200-350'  => static fn (int $p): bool => $p > 200000 && $p <= 350000,
            'over350'  => static fn (int $p): bool => $p > 350000,
        ] as $bucket => $predicate) {
            $res = $model->getCatalogPage(['price' => $bucket]);
            $this->assertGreaterThan(0, $res['total'], "Expected items in price bucket {$bucket}");
            foreach ($res['items'] as $row) {
                $this->assertTrue($predicate((int) $row['price']), "Price {$row['price']} out of {$bucket}");
            }
        }

        // Size + Condition + Available combined
        $combo = $model->getCatalogPage([
            'size'      => 'S',
            'condition' => 'pristine',
            'available' => '1',
        ]);
        $this->assertGreaterThan(0, $combo['total']);
        foreach ($combo['items'] as $row) {
            $this->assertSame('S', $row['size']);
            $this->assertSame(ItemModel::CONDITION_PRISTINE, $row['condition_grade']);
            $this->assertSame(ItemModel::STATUS_AVAILABLE, $row['status']);
        }

        // Search by SKU & name
        $bySku = $model->getCatalogPage(['q' => 'PT-0001']);
        $this->assertSame(1, $bySku['total']);
        $this->assertSame('Deconstructed Plaid Shacket', $bySku['items'][0]['name']);

        // Sort price-asc & price-desc & status-available
        $asc = $model->getCatalogPage(['sort' => 'price-asc'], 1, 20)['items'];
        $this->assertLessThanOrEqual((int) $asc[count($asc) - 1]['price'], (int) $asc[0]['price']);

        $desc = $model->getCatalogPage(['sort' => 'price-desc'], 1, 20)['items'];
        $this->assertGreaterThanOrEqual((int) $desc[count($desc) - 1]['price'], (int) $desc[0]['price']);

        $availFirst = $model->getCatalogPage(['sort' => 'status-available'], 1, 20)['items'];
        $this->assertSame(ItemModel::STATUS_AVAILABLE, $availFirst[0]['status']);
        $this->assertSame(ItemModel::STATUS_SOLD, $availFirst[count($availFirst) - 1]['status']);
    }
}
