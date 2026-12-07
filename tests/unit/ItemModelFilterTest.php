<?php

use App\Models\ItemModel;
use CodeIgniter\Test\CIUnitTestCase;

final class ItemModelFilterTest extends CIUnitTestCase
{
    public function testSanitizeFiltersWhitelistsValidValuesAndDefaultsInvalidOnes(): void
    {
        $clean = ItemModel::sanitizeFilters([
            'category'  => 'outerwear',
            'style'     => 'y2k',
            'price'     => 'under100',
            'size'      => 's',
            'condition' => '9.5',
            'available' => '1',
            'sort'      => 'price-asc',
            'q'         => '  shacket  ',
            'page'      => '2',
        ]);

        $this->assertSame('outerwear', $clean['category']);
        $this->assertSame('y2k', $clean['style']);
        $this->assertSame('under100', $clean['price']);
        $this->assertSame('S', $clean['size']);
        $this->assertSame('pristine', $clean['condition']);
        $this->assertSame('1', $clean['available']);
        $this->assertSame('price-asc', $clean['sort']);
        $this->assertSame('shacket', $clean['q']);
        $this->assertSame(2, $clean['page']);

        $malicious = ItemModel::sanitizeFilters([
            'category'  => "'; DROP TABLE items; --",
            'style'     => 'invalid_style',
            'price'     => 'free',
            'size'      => 'XXXL',
            'condition' => 'broken',
            'available' => 'yes',
            'sort'      => 'random()',
            'page'      => '-5',
        ]);

        $this->assertSame('all', $malicious['category']);
        $this->assertSame('all', $malicious['style']);
        $this->assertSame('all', $malicious['price']);
        $this->assertSame('all', $malicious['size']);
        $this->assertSame('all', $malicious['condition']);
        $this->assertSame('0', $malicious['available']);
        $this->assertSame('featured', $malicious['sort']);
        $this->assertSame(1, $malicious['page']);
    }

    public function testDepartmentCategorySlugsAreAccepted(): void
    {
        foreach (['women', 'men', 'kids', 'accessories-bags', 'adopted'] as $slug) {
            $clean = ItemModel::sanitizeFilters(['category' => $slug]);
            $this->assertSame($slug, $clean['category']);
        }
    }
}
