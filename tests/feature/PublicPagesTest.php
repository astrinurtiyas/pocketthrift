<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class PublicPagesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testHomepageRendersAllSectionsAndLiveCounts(): void
    {
        $result = $this->get('/');
        $result->assertOK();

        $body = $result->getJSON() ?: $result->response()->getBody();
        $this->assertStringContainsString('Curated Thrift.', $body);
        $this->assertStringContainsString('One-of-One.', $body);
        $this->assertStringContainsString('Belanja per Kategori', $body);
        $this->assertStringContainsString('Pilih Sesuai Gaya', $body);
        $this->assertStringContainsString('Pilih Sesuai Harga', $body);
        $this->assertStringContainsString('Koleksi Terbaru', $body);
        $this->assertStringContainsString('Cara Kerja Stok 1-of-1 di PocketThrift', $body);
        $this->assertStringContainsString('catalog?style=y2k', $body);
        $this->assertStringContainsString('catalog?price=under100', $body);
        $this->assertStringContainsString('catalog?category=women', $body);
    }

    public function testCatalogPageAndAjaxGridFilteringAndPagination(): void
    {
        $page = $this->get('/catalog?style=y2k');
        $page->assertOK();
        $html = $page->response()->getBody();
        $this->assertStringContainsString('Katalog Koleksi Preloved', $html);
        $this->assertStringContainsString('Distressed Cyber Bolero Top', $html);

        // AJAX grid endpoint returns JSON { html, count, hasMore, page }
        $ajax = $this->get('/catalog/grid?price=under100&available=1');
        $ajax->assertOK();
        $json = json_decode($ajax->response()->getBody(), true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('html', $json);
        $this->assertArrayHasKey('count', $json);
        $this->assertArrayHasKey('hasMore', $json);
        $this->assertSame(3, $json['count']);
        $this->assertFalse($json['hasMore']);
        $this->assertStringContainsString('Safety-Pin Ribbed Baby Tee', $json['html']);

        // Pagination check (16 seeded items -> page 1 has 12 and hasMore = true, page 2 has 4 and hasMore = false)
        $page1 = json_decode($this->get('/catalog/grid?page=1')->response()->getBody(), true);
        $this->assertSame(16, $page1['count']);
        $this->assertTrue($page1['hasMore']);

        $page2 = json_decode($this->get('/catalog/grid?page=2')->response()->getBody(), true);
        $this->assertSame(16, $page2['count']);
        $this->assertFalse($page2['hasMore']);

        // Empty result check
        $empty = json_decode($this->get('/catalog/grid?q=nonexistent_xyz_999')->response()->getBody(), true);
        $this->assertSame(0, $empty['count']);
        $this->assertFalse($empty['hasMore']);
        $this->assertSame('', trim($empty['html']));
    }

    public function testItemDetailAvailableBookedSoldAnd404(): void
    {
        // Available item: has Add to Bag, Checkout Now, LD = 62*2 = 124, recommendations, and no Styling Notes section
        $avail = $this->get('/item/deconstructed-plaid-shacket');
        $avail->assertOK();
        $availBody = $avail->response()->getBody();
        $this->assertStringContainsString('Deconstructed Plaid Shacket', $availBody);
        $this->assertStringContainsString('Rp 340.000', $availBody);
        $this->assertStringContainsString('LD 124', $availBody);
        $this->assertStringContainsString('Tambah ke Tas', $availBody);
        $this->assertStringContainsString('Checkout Sekarang', $availBody);
        $this->assertStringNotContainsString('Tips Styling &amp; Ide Outfit', $availBody);
        $this->assertStringContainsString('Mungkin Kamu Juga Suka', $availBody);

        // Item with empty styling_tips hides the Styling Notes section
        $noTips = $this->get('/item/silver-hardware-choker-chain');
        $noTips->assertOK();
        $this->assertStringNotContainsString('Tips Styling &amp; Ide Outfit', $noTips->response()->getBody());

        // Booked item: disabled booked button
        $booked = $this->get('/item/distressed-cyber-bolero-top');
        $booked->assertOK();
        $this->assertStringContainsString('Dibooking — sedang dicheckout pembeli lain', $booked->response()->getBody());

        // Sold item: Terjual Habis + View similar link
        $sold = $this->get('/item/futuristic-metallic-moon-bag');
        $sold->assertOK();
        $soldBody = $sold->response()->getBody();
        $this->assertStringContainsString('Terjual Habis', $soldBody);
        $this->assertStringContainsString('Lihat koleksi serupa di Y2K Cyber', $soldBody);

        // Unknown slug -> 404 matching design
        $notFound = $this->get('/item/does-not-exist-slug');
        $notFound->assertStatus(404);
        $this->assertStringContainsString('Koleksi Tidak Ditemukan', $notFound->response()->getBody());
    }
}
