<?php

use App\Models\ItemModel;
use App\Models\OrderModel;
use App\Services\CartService;
use App\Services\GoogleAuthService;
use CodeIgniter\Test\CIUnitTestCase;

final class Phase3ServicesTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['currency', 'url', 'form']);
    }

    public function testGoogleAuthSanitizeRedirectBlocksOpenRedirects(): void
    {
        $service = new GoogleAuthService();

        $this->assertSame('/cart', $service->sanitizeRedirect('/cart'));
        $this->assertSame('/catalog?style=y2k', $service->sanitizeRedirect('/catalog?style=y2k'));
        $this->assertSame('/', $service->sanitizeRedirect('https://evil.com/phish'));
        $this->assertSame('/', $service->sanitizeRedirect('//evil.com/phish'));
        $this->assertSame('/', $service->sanitizeRedirect('javascript:alert(1)'));
        $this->assertSame('/', $service->sanitizeRedirect("/cart\r\nSet-Cookie: x=1"));
        $this->assertSame('/', $service->sanitizeRedirect(''));
        $this->assertSame('/', $service->sanitizeRedirect(null));
    }

    public function testCartServiceRejectsBookedAndSoldItemsAndCapsQtyAtOne(): void
    {
        $session = session();
        $session->remove('cart');

        $fakeItems = [
            1 => ['id' => 1, 'name' => 'Avail Tee', 'status' => ItemModel::STATUS_AVAILABLE, 'price' => 95000],
            2 => ['id' => 2, 'name' => 'Booked Top', 'status' => ItemModel::STATUS_BOOKED, 'price' => 195000],
            3 => ['id' => 3, 'name' => 'Sold Bag', 'status' => ItemModel::STATUS_SOLD, 'price' => 235000],
        ];

        $mockModel = $this->createMock(ItemModel::class);
        $mockModel->method('find')->willReturnCallback(static fn ($id) => $fakeItems[(int) $id] ?? null);

        $cart = new CartService($session, $mockModel);

        // Add available item
        $res1 = $cart->add(1);
        $this->assertTrue($res1['ok']);
        $this->assertSame(1, $res1['count']);

        // Adding same item again does not duplicate
        $resDup = $cart->add(1);
        $this->assertTrue($resDup['ok']);
        $this->assertTrue($resDup['alreadyInCart']);
        $this->assertSame(1, $resDup['count']);

        // Booked item rejected
        $resBooked = $cart->add(2);
        $this->assertFalse($resBooked['ok']);
        $this->assertStringContainsString('dibooking', strtolower($resBooked['message']));

        // Sold item rejected
        $resSold = $cart->add(3);
        $this->assertFalse($resSold['ok']);
        $this->assertStringContainsString('terjual', strtolower($resSold['message']));

        // Remove item
        $resRem = $cart->remove(1);
        $this->assertTrue($resRem['ok']);
        $this->assertSame(0, $resRem['count']);
    }

    public function testCheckoutFourStatesAndLoginModalRenderCleanly(): void
    {
        $emptyHtml = view('pages/cart_checkout', [
            'title'     => 'Empty Bag',
            'activeNav' => 'cart',
            'viewState' => 'empty',
        ]);
        $this->assertStringContainsString('Tas Belanjamu Masih Kosong', $emptyHtml);
        $this->assertStringNotContainsString('btn-state-empty', $emptyHtml);

        $bagHtml = view('pages/cart_checkout', [
            'title'            => 'Bag',
            'activeNav'        => 'cart',
            'viewState'        => 'bag',
            'availableItems'   => [[
                'id'              => 1,
                'sku'             => 'PT-0001',
                'slug'            => 'plaid-shacket',
                'name'            => 'Deconstructed Plaid Shacket',
                'size'            => 'L',
                'price'           => 340000,
                'measure_chest_cm'=> 62,
                'condition_grade' => 'great',
                'image_front'     => 'assets/images/placeholder-item.svg',
                'status'          => 'available',
            ]],
            'unavailableItems' => [],
            'subtotal'         => 340000,
            'shippingFee'      => 18000,
            'total'            => 358000,
            'activeOrder'      => null,
        ]);
        $this->assertStringContainsString('Deconstructed Plaid Shacket', $bagHtml);
        $this->assertStringContainsString('Penanganan Koleksi 1-of-1', $bagHtml);
        $this->assertStringNotContainsString('voucher-input', $bagHtml);

        $activeHtml = view('pages/cart_checkout', [
            'title'            => 'Checkout',
            'activeNav'        => 'cart',
            'viewState'        => 'active',
            'order'            => [
                'order_number'    => 'PKT-ORD-2026-0001',
                'status'          => OrderModel::STATUS_AWAITING_PAYMENT,
                'recipient_name'  => 'Reza',
                'recipient_phone' => '08123456789',
                'address'         => 'Jl. Senopati 42',
                'province'        => 'DKI Jakarta',
                'city'            => 'Jakarta Selatan',
                'postal_code'     => '12190',
                'subtotal'        => 340000,
                'shipping_fee'    => 18000,
                'total'           => 358000,
                'expires_at'      => date('Y-m-d H:i:s', time() + 900),
            ],
            'orderItems'       => [[
                'item_id'     => 1,
                'item_name'   => 'Deconstructed Plaid Shacket',
                'price'       => 340000,
                'sku'         => 'PT-0001',
                'size'        => 'L',
                'image_front' => 'assets/images/placeholder-item.svg',
            ]],
            'lockMinutes'        => 15,
            'serverNowMs'        => time() * 1000,
            'expiresAtMs'        => (time() + 900) * 1000,
            'midtransClientKey'  => 'SB-Mid-client-TEST',
            'midtransSnapJsUrl'  => 'https://app.sandbox.midtrans.com/snap/snap.js',
            'midtransConfigured' => true,
        ]);
        $this->assertStringContainsString('PKT-ORD-2026-0001', $activeHtml);
        $this->assertStringContainsString('lock-countdown', $activeHtml);
        $this->assertStringContainsString('Bayar Sekarang', $activeHtml);
        $this->assertStringContainsString('https://app.sandbox.midtrans.com/snap/snap.js', $activeHtml);
        $this->assertStringContainsString('data-client-key="SB-Mid-client-TEST"', $activeHtml);
        $this->assertStringNotContainsString('payment_proof', $activeHtml);
        $this->assertStringNotContainsString('8040192833', $activeHtml);

        $expiredHtml = view('pages/cart_checkout', [
            'title'      => 'Expired',
            'activeNav'  => 'cart',
            'viewState'  => 'expired',
            'orderItems' => [],
        ]);
        $this->assertStringContainsString('Waktu Kunci 15 Menit Sudah Habis', $expiredHtml);
    }

    public function testMyOrdersEmptyAndPopulatedStepperRender(): void
    {
        $emptyOrders = view('pages/orders', [
            'title'         => 'My Orders',
            'activeNav'     => 'orders',
            'orders'        => [],
            'selectedOrder' => null,
            'statusFilter'  => 'all',
            'counts'        => ['all' => 0, 'awaiting_payment' => 0, 'order_created' => 0, 'shipped' => 0, 'completed' => 0],
        ]);
        $this->assertStringContainsString('Belum Ada Pesanan Dibuat', $emptyOrders);

        $order = [
            'order_number'       => 'PKT-ORD-2026-0002',
            'status'             => OrderModel::STATUS_AWAITING_PAYMENT,
            'recipient_name'     => 'Reza',
            'recipient_phone'    => '08123456789',
            'address'            => 'Jl. Senopati 42',
            'city'               => 'Jakarta Selatan',
            'province'           => 'DKI Jakarta',
            'postal_code'        => '12190',
            'subtotal'           => 340000,
            'shipping_fee'       => 18000,
            'total'              => 358000,
            'payment_type'       => 'bank_transfer',
            'payment_method'     => 'bank_transfer',
            'transaction_status' => 'pending',
            'snap_token'         => 'snap-token-resume-1',
            'payment_proof_path' => null,
            'paid_at'            => null,
            'created_at'         => date('Y-m-d H:i:s', time() - 120),
            'expires_at'         => date('Y-m-d H:i:s', time() + 600),
            'courier'            => 'J&T Express',
            'tracking_number'    => null,
            'items'              => [[
                'item_name'   => 'Deconstructed Plaid Shacket',
                'price'       => 340000,
                'sku'         => 'PT-0001',
                'size'        => 'L',
                'image_front' => 'assets/images/placeholder-item.svg',
            ]],
        ];

        $detailHtml = view('partials/order_detail', ['order' => $order]);
        $this->assertStringContainsString('Pembayaran sedang diproses', $detailHtml);
        $this->assertStringNotContainsString('Bukti diterima, menunggu verifikasi', $detailHtml);
        $this->assertStringContainsString('Lanjutkan Pembayaran', $detailHtml);
        $this->assertStringContainsString('data-resume-snap="snap-token-resume-1"', $detailHtml);
        $this->assertStringContainsString('Virtual Account / Transfer Bank', $detailHtml);
        $this->assertStringNotContainsString('Thumbnail bukti pembayaran', $detailHtml);
        $this->assertStringContainsString('Menunggu Pembayaran', OrderModel::statusLabel($order['status']));
        $this->assertStringContainsString('PKT-ORD-2026-0002', $detailHtml);
    }
}
