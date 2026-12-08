<?php

use App\Models\ItemModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

final class HeaderSubNavTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['currency', 'url']);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('request');
        parent::tearDown();
    }

    /**
     * Render partials/header.php with a simulated URI path and GET query array.
     *
     * @param array<string, string> $query
     * @param array<string, mixed>  $viewData
     */
    private function renderHeaderFor(string $path, array $query = [], array $viewData = []): string
    {
        Services::resetSingle('request');
        $request = Services::incomingrequest(null, false);
        $request->getUri()->setPath($path);
        $request->setGlobal('get', $query);

        return view('partials/header', $viewData, ['debug' => false]);
    }

    private function assertSingleActiveSubNav(string $html, ?string $expectedKey): void
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new DOMXPath($dom);

        $allDots  = $xpath->query('//nav[@id="header-subnav"]//span[@data-subnav-dot]');
        $dotCount = $allDots !== false ? $allDots->length : 0;

        if ($expectedKey === null) {
            $this->assertSame(0, $dotCount, 'Expected zero active blue dots on non-matching route.');
            $this->assertStringNotContainsString('aria-current="page"', $html);
            return;
        }

        $this->assertSame(1, $dotCount, 'Expected exactly one #89CFF0 blue dot in header sub-navigation.');

        $activeLinks = $xpath->query('//nav[@id="header-subnav"]/a[@aria-current="page"]');
        $this->assertNotFalse($activeLinks);
        $this->assertSame(1, $activeLinks->length);

        /** @var DOMElement $activeEl */
        $activeEl = $activeLinks->item(0);
        $this->assertSame($expectedKey, $activeEl->getAttribute('data-subnav'));
        $this->assertStringContainsString('font-bold', $activeEl->getAttribute('class'));
        $this->assertStringContainsString('text-[#141414]', $activeEl->getAttribute('class'));

        $dotsInsideActive = $xpath->query('.//span[@data-subnav-dot]', $activeEl);
        $this->assertNotFalse($dotsInsideActive);
        $this->assertSame(1, $dotsInsideActive->length);
    }

    public function testHomeHasNoStaticBlueDots(): void
    {
        $html = $this->renderHeaderFor('/', [], ['activeNav' => 'home']);
        $this->assertSingleActiveSubNav($html, null);
    }

    public function testCatalogWithoutFiltersActivatesAllVault(): void
    {
        $html = $this->renderHeaderFor('catalog', [], [
            'activeNav' => 'catalog',
            'filters'   => ItemModel::sanitizeFilters([]),
        ]);
        $this->assertSingleActiveSubNav($html, 'all-vault');
    }

    public function testCatalogCategoryFiltersActivateWomenMenKidsAndAdopted(): void
    {
        foreach (['women', 'men', 'kids', 'adopted'] as $cat) {
            $query = ['category' => $cat];
            $html  = $this->renderHeaderFor('catalog', $query, [
                'activeNav' => 'catalog',
                'filters'   => ItemModel::sanitizeFilters($query),
            ]);
            $this->assertSingleActiveSubNav($html, $cat);
        }
    }

    public function testCatalogStyleAndPriceFiltersActivateStyleAndPriceMenus(): void
    {
        $styleQuery = ['style' => 'y2k'];
        $styleHtml  = $this->renderHeaderFor('catalog', $styleQuery, [
            'activeNav' => 'catalog',
            'filters'   => ItemModel::sanitizeFilters($styleQuery),
        ]);
        $this->assertSingleActiveSubNav($styleHtml, 'style');

        $priceQuery = ['price' => 'under100'];
        $priceHtml  = $this->renderHeaderFor('catalog', $priceQuery, [
            'activeNav' => 'catalog',
            'filters'   => ItemModel::sanitizeFilters($priceQuery),
        ]);
        $this->assertSingleActiveSubNav($priceHtml, 'price');
    }

    public function testCatalogNewestSortActivatesFreshDrops(): void
    {
        foreach ([['sort' => 'newest'], ['sort' => 'featured'], ['drop' => 'fresh']] as $query) {
            $html = $this->renderHeaderFor('catalog', $query, [
                'activeNav' => 'catalog',
                'filters'   => ItemModel::sanitizeFilters($query),
            ]);
            $this->assertSingleActiveSubNav($html, 'fresh');
        }
    }
}
