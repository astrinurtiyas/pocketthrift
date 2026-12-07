<?php

namespace App\Controllers;

use App\Services\CartService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\ResponseInterface;

class CartController extends BaseController
{
    public function index(): string
    {
        (new StockLockService())->releaseExpired();

        $cartService = new CartService();
        $summary     = $cartService->getBagSummary();
        $isEmpty     = empty($summary['availableItems']) && empty($summary['unavailableItems']);

        $activeOrder = null;
        $user        = session()->get('user');
        if ($user) {
            $activeOrder = model(\App\Models\OrderModel::class)
                ->where('user_id', (int) $user['id'])
                ->where('status', \App\Models\OrderModel::STATUS_AWAITING_PAYMENT)
                ->where('paid_at IS NULL', null, false)
                ->where('expires_at >', date('Y-m-d H:i:s'))
                ->orderBy('id', 'DESC')
                ->first();
        }

        return view('pages/cart_checkout', [
            'title'            => 'Bag & Checkout — PocketThrift Curated 1-of-1 Vault',
            'metaDescription'  => 'Review your curated 1-of-1 preloved bag and start your 15-minute checkout lock.',
            'activeNav'        => 'cart',
            'viewState'        => $isEmpty ? 'empty' : 'bag',
            'availableItems'   => $summary['availableItems'],
            'unavailableItems' => $summary['unavailableItems'],
            'subtotal'         => $summary['subtotal'],
            'shippingFee'      => $summary['shippingFee'],
            'total'            => $summary['total'],
            'activeOrder'      => $activeOrder,
            'loginPreviewItem' => $summary['availableItems'][0] ?? null,
        ]);
    }

    public function add(): ResponseInterface
    {
        (new StockLockService())->releaseExpired();

        $itemId = $this->extractItemId();
        $result = (new CartService())->add($itemId);

        $statusCode = $result['ok'] ? 200 : 409;

        return $this->response->setStatusCode($statusCode)->setJSON([
            'ok'            => $result['ok'],
            'message'       => $result['message'],
            'count'         => $result['count'],
            'alreadyInCart' => $result['alreadyInCart'] ?? false,
            'csrf'          => csrf_hash(),
        ]);
    }

    public function remove(): ResponseInterface
    {
        $itemId = $this->extractItemId();
        $result = (new CartService())->remove($itemId);

        return $this->response->setJSON([
            'ok'      => $result['ok'],
            'message' => $result['message'],
            'count'   => $result['count'],
            'csrf'    => csrf_hash(),
        ]);
    }

    private function extractItemId(): int
    {
        $json = $this->request->getJSON(true);
        if (is_array($json) && isset($json['item_id'])) {
            return (int) $json['item_id'];
        }

        return (int) $this->request->getPost('item_id');
    }
}
