<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Services\CartService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class CheckoutController extends BaseController
{
    public function start(): RedirectResponse
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $lockService = new StockLockService();
        $cartService = new CartService();

        // Optional direct item_id from "Checkout Now" on Product Detail
        $directItemId = (int) $this->request->getPost('item_id');
        if ($directItemId > 0) {
            $addResult = $cartService->add($directItemId);
            if (! $addResult['ok']) {
                return redirect()->to('/cart')->with('error', $addResult['message']);
            }
        }

        $summary  = $cartService->getBagSummary();
        $itemIds  = array_map(static fn (array $item): int => (int) $item['id'], $summary['availableItems']);
        $lockRes  = $lockService->startCheckout($userId, $itemIds);

        if (! $lockRes['ok']) {
            if (! empty($lockRes['failedItemId'])) {
                $cartService->remove((int) $lockRes['failedItemId']);
            }

            return redirect()->to('/cart')->with('error', $lockRes['message'] ?? 'Unable to lock items.');
        }

        if (empty($lockRes['existing'])) {
            $cartService->clear();
        }

        return redirect()->to('/checkout/' . urlencode((string) $lockRes['order_number']));
    }

    public function show(string $orderNumber): string|RedirectResponse|ResponseInterface
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $lockService = new StockLockService();
        $lockService->releaseExpired();

        $orderModel = model(OrderModel::class);
        $order      = $orderModel
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $order) {
            return $this->response->setStatusCode(404)->setBody(view('pages/not_found', [
                'title'         => 'Checkout Not Found — PocketThrift',
                'activeNav'     => 'cart',
                'requestedSlug' => $orderNumber,
            ]));
        }

        if (in_array($order['status'], [
            OrderModel::STATUS_ORDER_CREATED,
            OrderModel::STATUS_SHIPPED,
            OrderModel::STATUS_COMPLETED,
        ], true)) {
            return redirect()->to('/orders?order=' . urlencode($orderNumber));
        }

        $orderItems = model(OrderItemModel::class)->getByOrder((int) $order['id']);
        $isExpired  = $order['status'] === OrderModel::STATUS_EXPIRED
            || ($order['status'] === OrderModel::STATUS_AWAITING_PAYMENT && empty($order['paid_at']) && $order['expires_at'] < date('Y-m-d H:i:s'));

        $paymentSubmitted = ! empty($order['paid_at']) || (bool) session()->getFlashdata('payment_submitted');

        return view('pages/cart_checkout', [
            'title'            => 'Checkout ' . $orderNumber . ' — PocketThrift',
            'metaDescription'  => 'Complete your 15-minute 1-of-1 booking checkout at PocketThrift.',
            'activeNav'        => 'cart',
            'viewState'        => $isExpired ? 'expired' : 'active',
            'order'            => $order,
            'orderItems'       => $orderItems,
            'paymentSubmitted' => $paymentSubmitted,
            'lockMinutes'      => $lockService->lockMinutes(),
            'serverNowMs'      => (int) round(microtime(true) * 1000),
            'expiresAtMs'      => strtotime((string) $order['expires_at']) * 1000,
            'bankBcaNumber'    => (string) env('BANK_BCA_NUMBER', '8040192833'),
            'bankBcaName'      => (string) env('BANK_BCA_NAME', 'PT SAKU THRIFT NUSANTARA'),
            'qrisImagePath'    => (string) env('QRIS_IMAGE_PATH', '/assets/images/qris-placeholder.svg'),
        ]);
    }

    public function submit(string $orderNumber): RedirectResponse
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $rules = [
            'recipient_name'  => 'required|min_length[2]|max_length[120]',
            'recipient_phone' => ['required', 'regex_match[/^(\+62|62|0)8[1-9][0-9\-\s]{6,13}$/]'],
            'address'         => 'required|min_length[5]|max_length[1000]',
            'province'        => 'required|max_length[80]',
            'city'            => 'required|max_length[80]',
            'postal_code'     => 'required|regex_match[/^\d{5}$/]',
            'payment_method'  => 'required|in_list[bca,qris]',
        ];

        $messages = [
            'recipient_phone' => [
                'regex_match' => 'Please enter a valid Indonesian phone number starting with 08 or +62.',
            ],
            'postal_code' => [
                'regex_match' => 'Postal code must be exactly 5 digits.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $proofFile = $this->request->getFile('payment_proof');
        if (! $proofFile || ! $proofFile->isValid() || $proofFile->hasMoved()) {
            return redirect()->back()->withInput()->with('error', 'Please upload a valid payment proof file (JPG, PNG, WEBP, or PDF up to 3 MB).');
        }

        if ($proofFile->getSize() > 3 * 1024 * 1024) {
            return redirect()->back()->withInput()->with('error', 'Payment proof exceeds the maximum size of 3 MB.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $realMime     = $proofFile->getMimeType();
        if (! in_array($realMime, $allowedMimes, true)) {
            return redirect()->back()->withInput()->with('error', 'Invalid file type. Only JPG, PNG, WEBP, and PDF files are accepted.');
        }

        $proofDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'proofs';
        if (! is_dir($proofDir)) {
            mkdir($proofDir, 0755, true);
        }

        $randomName = $proofFile->getRandomName();
        $proofFile->move($proofDir, $randomName);
        $storedRelativePath = 'proofs/' . $randomName;

        $lockService = new StockLockService();
        $result      = $lockService->submitPayment($orderNumber, $userId, [
            'recipient_name'  => trim((string) $this->request->getPost('recipient_name')),
            'recipient_phone' => trim((string) $this->request->getPost('recipient_phone')),
            'address'         => trim((string) $this->request->getPost('address')),
            'province'        => trim((string) $this->request->getPost('province')),
            'city'            => trim((string) $this->request->getPost('city')),
            'postal_code'     => trim((string) $this->request->getPost('postal_code')),
            'payment_method'  => (string) $this->request->getPost('payment_method'),
        ], $storedRelativePath);

        if (! $result['ok']) {
            $fullPath = $proofDir . DIRECTORY_SEPARATOR . $randomName;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }

            if (! empty($result['expired'])) {
                return redirect()->to('/checkout/' . urlencode($orderNumber))->with('error', $result['message']);
            }

            return redirect()->back()->withInput()->with('error', $result['message']);
        }

        return redirect()->to('/checkout/' . urlencode($orderNumber))
            ->with('payment_submitted', $orderNumber)
            ->with('success', 'Payment proof uploaded! Awaiting admin verification.');
    }
}
