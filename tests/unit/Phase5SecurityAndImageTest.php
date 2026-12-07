<?php

use App\Filters\SecurityHeadersFilter;
use App\Services\ImageService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Cookie;
use Config\Services;
use Config\Session;

final class Phase5SecurityAndImageTest extends CIUnitTestCase
{
    public function testSecurityHeadersFilterSetsRequiredHeaders(): void
    {
        $filter   = new SecurityHeadersFilter();
        $request  = Services::incomingrequest(null, false);
        $response = Services::response();

        $out = $filter->after($request, $response);

        $this->assertSame('nosniff', $out->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('DENY', $out->getHeaderLine('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $out->getHeaderLine('Referrer-Policy'));
    }

    public function testCookieAndSessionSecurityDefaults(): void
    {
        $cookie  = new Cookie();
        $session = new Session();

        $this->assertTrue($cookie->httponly);
        $this->assertSame('Lax', $cookie->samesite);
        $this->assertTrue($session->regenerateDestroy);
    }

    public function testImageServiceResizesOversizedImageToMax1200Px(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not loaded.');
        }

        $tmpLarge = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'test_large_' . uniqid() . '.jpg';
        $tmpSmall = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'test_small_' . uniqid() . '.png';

        $imgLarge = imagecreatetruecolor(2400, 1600);
        imagejpeg($imgLarge, $tmpLarge, 90);
        imagedestroy($imgLarge);

        $imgSmall = imagecreatetruecolor(800, 600);
        imagepng($imgSmall, $tmpSmall);
        imagedestroy($imgSmall);

        try {
            $service = new ImageService();
            $this->assertTrue($service->resizeToMaxLongSide($tmpLarge, 1200));
            $infoLarge = getimagesize($tmpLarge);
            $this->assertSame(1200, $infoLarge[0]);
            $this->assertSame(800, $infoLarge[1]);

            $this->assertTrue($service->resizeToMaxLongSide($tmpSmall, 1200));
            $infoSmall = getimagesize($tmpSmall);
            $this->assertSame(800, $infoSmall[0]);
            $this->assertSame(600, $infoSmall[1]);
        } finally {
            if (is_file($tmpLarge)) {
                @unlink($tmpLarge);
            }
            if (is_file($tmpSmall)) {
                @unlink($tmpSmall);
            }
        }
    }
}
