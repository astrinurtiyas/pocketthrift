<?php

use CodeIgniter\Test\CIUnitTestCase;

final class CurrencyHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('currency');
    }

    public function testRupiahFormatsIntegerAmountsWithoutDecimals(): void
    {
        $this->assertSame('Rp 185.000', rupiah(185000));
        $this->assertSame('Rp 45.000', rupiah(45000));
        $this->assertSame('Rp 0', rupiah(0));
        $this->assertSame('Rp 1.250.000', rupiah(1250000));
        $this->assertSame('-Rp 15.000', rupiah(-15000));
    }

    public function testItemImageUrlFallsBackToNeutralPlaceholder(): void
    {
        $this->assertStringEndsWith('assets/images/placeholder-item.svg', item_image_url(null));
        $this->assertStringEndsWith('assets/images/placeholder-item.svg', item_image_url(''));
        $this->assertStringEndsWith('uploads/items/test.jpg', item_image_url('uploads/items/test.jpg'));
    }
}
