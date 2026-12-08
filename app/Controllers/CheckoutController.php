<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class CheckoutController extends BaseController
{
    public function start(): RedirectResponse
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $lockService = $this->makeStockLockService();
        $cartService = new CartService();

        // Optional direct item_id from "Checkout Now" on Product Detail
        $directItemId = (int) $this->request->getPost('item_id');
        if ($directItemId > 0) {
            $addResult = $cartService->add($directItemId);
            if (! $addResult['ok']) {
                return redirect()->to('/cart')->with('error', $addResult['message']);
            }
        }

        $summary = $cartService->getBagSummary();
        $itemIds = array_map(static fn (array $item): int => (int) $item['id'], $summary['availableItems']);
        $lockRes = $lockService->startCheckout($userId, $itemIds);

        if (! $lockRes['ok']) {
            if (! empty($lockRes['failedItemId'])) {
                $cartService->remove((int) $lockRes['failedItemId']);
            }

            return redirect()->to('/cart')->with('error', $lockRes['message'] ?? 'Gagal mengunci item untuk checkout.');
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

        /** @var MidtransService $midtrans */
        $midtrans    = service('midtrans');
        $lockService = $this->makeStockLockService($midtrans);
        $lockService->releaseExpired();

        $orderModel = model(OrderModel::class);
        $order      = $orderModel
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $order) {
            return $this->response->setStatusCode(404)->setBody(view('pages/not_found', [
                'title'         => 'Checkout Tidak Ditemukan — PocketThrift',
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
            || $order['status'] === OrderModel::STATUS_CANCELLED
            || ($order['status'] === OrderModel::STATUS_AWAITING_PAYMENT && empty($order['paid_at']) && $order['expires_at'] < date('Y-m-d H:i:s'));

        return view('pages/cart_checkout', [
            'title'              => 'Checkout ' . $orderNumber . ' — PocketThrift',
            'metaDescription'    => 'Selesaikan pembayaran booking 15 menit koleksi 1-of-1 kamu di PocketThrift.',
            'activeNav'          => 'cart',
            'viewState'          => $isExpired ? 'expired' : 'active',
            'order'              => $order,
            'orderItems'         => $orderItems,
            'lockMinutes'        => $lockService->lockMinutes(),
            'serverNowMs'        => (int) round(microtime(true) * 1000),
            'expiresAtMs'        => strtotime((string) $order['expires_at']) * 1000,
            'midtransClientKey'  => $midtrans->getClientKey(),
            'midtransSnapJsUrl'  => $midtrans->snapJsUrl(),
            'midtransConfigured' => $midtrans->isConfigured(),
        ]);
    }

    /**
     * Validate shipping form, persist shipping fields under FOR UPDATE,
     * and create or reuse the Midtrans Snap token. Never confirms payment.
     */
    public function pay(string $orderNumber): ResponseInterface
    {
        $user   = session()->get('user') ?? [];
        $userId = (int) ($user['id'] ?? 0);

        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        if (str_contains($contentType, 'application/json')) {
            $rawInput = $this->request->getJSON(true);
            $input    = is_array($rawInput) ? $rawInput : [];
        } else {
            $input = $this->request->getPost();
            if (! is_array($input)) {
                $input = [];
            }
        }

        $rules = [
            'recipient_name'  => 'required|min_length[2]|max_length[120]',
            'recipient_phone' => ['required', 'regex_match[/^(\+62|62|0)8[1-9][0-9\-\s]{6,13}$/]'],
            'address'         => 'required|min_length[5]|max_length[1000]',
            'province'        => 'required|max_length[80]',
            'city'            => 'required|max_length[80]',
            'postal_code'     => 'required|regex_match[/^\d{5}$/]',
        ];

        $messages = [
            'recipient_name' => [
                'required'   => 'Nama penerima wajib diisi.',
                'min_length' => 'Nama penerima minimal 2 karakter.',
            ],
            'recipient_phone' => [
                'required'    => 'Nomor WhatsApp / HP wajib diisi.',
                'regex_match' => 'Masukkan nomor HP Indonesia yang valid (diawali 08 atau +62).',
            ],
            'address' => [
                'required'   => 'Alamat lengkap pengiriman wajib diisi.',
                'min_length' => 'Alamat pengiriman minimal 5 karakter.',
            ],
            'city' => [
                'required' => 'Kota / kabupaten wajib diisi.',
            ],
            'postal_code' => [
                'required'    => 'Kode pos wajib diisi.',
                'regex_match' => 'Kode pos harus terdiri dari 5 digit angka.',
            ],
        ];

        $validation = service('validation');
        $validation->reset();
        $validation->setRules($rules, $messages);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => implode(' ', $validation->getErrors()),
                'errors'  => $validation->getErrors(),
                'csrf'    => csrf_hash(),
            ]);
        }

        $shippingData = [
            'recipient_name'  => trim((string) ($input['recipient_name'] ?? '')),
            'recipient_phone' => trim((string) ($input['recipient_phone'] ?? '')),
            'address'         => trim((string) ($input['address'] ?? '')),
            'province'        => trim((string) ($input['province'] ?? '')),
            'city'            => trim((string) ($input['city'] ?? '')),
            'postal_code'     => trim((string) ($input['postal_code'] ?? '')),
        ];

        /** @var MidtransService $midtrans */
        $midtrans = service('midtrans');
        $db       = \Config\Database::connect();
        $now      = date('Y-m-d H:i:s');

        $db->transBegin();

        try {
            if ($db->DBDriver === 'MySQLi') {
                $order = $db->query(
                    'SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1 FOR UPDATE',
                    [$orderNumber, $userId]
                )->getRowArray();
            } else {
                $order = $db->table('orders')
                    ->where('order_number', $orderNumber)
                    ->where('user_id', $userId)
                    ->get()
                    ->getRowArray();
            }

            if (! $order) {
                $db->transRollback();

                return $this->response->setStatusCode(404)->setJSON([
                    'ok'      => false,
                    'message' => 'Pesanan tidak ditemukan.',
                    'csrf'    => csrf_hash(),
                ]);
            }

            if (in_array($order['status'], [
                OrderModel::STATUS_ORDER_CREATED,
                OrderModel::STATUS_SHIPPED,
                OrderModel::STATUS_COMPLETED,
            ], true)) {
                $db->transRollback();

                return $this->response->setStatusCode(409)->setJSON([
                    'ok'           => false,
                    'paid'         => true,
                    'status'       => $order['status'],
                    'redirect_url' => site_url('orders?order=' . urlencode($orderNumber)),
                    'message'      => 'Pesanan ini sudah dibayar.',
                    'csrf'         => csrf_hash(),
                ]);
            }

            if ($order['status'] !== OrderModel::STATUS_AWAITING_PAYMENT) {
                $db->transRollback();

                return $this->response->setStatusCode(410)->setJSON([
                    'ok'      => false,
                    'expired' => true,
                    'status'  => $order['status'],
                    'message' => 'Waktu kunci checkout 15 menit sudah habis. Item telah dikembalikan ke katalog.',
                    'csrf'    => csrf_hash(),
                ]);
            }

            if (empty($order['paid_at']) && $order['expires_at'] < $now) {
                $db->transRollback();

                // Let StockLockService::releaseExpired check Midtrans status once before expiring
                $this->makeStockLockService($midtrans)->releaseExpired();
                $refreshed = model(OrderModel::class)->where('id', (int) $order['id'])->first();

                if ($refreshed && $refreshed['status'] === OrderModel::STATUS_ORDER_CREATED) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'ok'           => false,
                        'paid'         => true,
                        'status'       => $refreshed['status'],
                        'redirect_url' => site_url('orders?order=' . urlencode($orderNumber)),
                        'message'      => 'Pembayaran untuk pesanan ini sudah terkonfirmasi.',
                        'csrf'         => csrf_hash(),
                    ]);
                }

                return $this->response->setStatusCode(410)->setJSON([
                    'ok'      => false,
                    'expired' => true,
                    'status'  => $refreshed['status'] ?? OrderModel::STATUS_EXPIRED,
                    'message' => 'Waktu kunci checkout 15 menit sudah habis. Item telah dikembalikan ke katalog.',
                    'csrf'    => csrf_hash(),
                ]);
            }

            // Persist shipping details inside the FOR UPDATE transaction
            $db->table('orders')
                ->where('id', (int) $order['id'])
                ->update(array_merge($shippingData, ['updated_at' => $now]));

            $snapToken = trim((string) ($order['snap_token'] ?? ''));

            if ($snapToken === '') {
                if (! $midtrans->isConfigured()) {
                    $db->transRollback();

                    return $this->response->setStatusCode(503)->setJSON([
                        'ok'      => false,
                        'message' => 'Gateway pembayaran Midtrans belum dikonfigurasi. Lengkapi kredensial di file .env.',
                        'csrf'    => csrf_hash(),
                    ]);
                }

                $orderItems   = model(OrderItemModel::class)->getByOrder((int) $order['id']);
                $orderForSnap = array_merge($order, $shippingData);
                $snapResult   = $midtrans->createSnapTransaction($orderForSnap, $orderItems, $user);
                $snapToken    = (string) ($snapResult['token'] ?? '');

                if ($snapToken === '') {
                    $db->transRollback();

                    return $this->response->setStatusCode(502)->setJSON([
                        'ok'      => false,
                        'message' => 'Gagal memulai sesi Midtrans Snap. Silakan coba lagi.',
                        'csrf'    => csrf_hash(),
                    ]);
                }

                $db->table('orders')
                    ->where('id', (int) $order['id'])
                    ->update([
                        'snap_token'        => $snapToken,
                        'midtrans_order_id' => $order['order_number'],
                        'updated_at'        => $now,
                    ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->response->setStatusCode(500)->setJSON([
                    'ok'      => false,
                    'message' => 'Gagal menyimpan detail pengiriman.',
                    'csrf'    => csrf_hash(),
                ]);
            }

            $db->transCommit();

            return $this->response->setStatusCode(200)->setJSON([
                'ok'         => true,
                'snap_token' => $snapToken,
                'message'    => 'Sesi pembayaran siap.',
                'csrf'       => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'CheckoutController::pay failed for ' . $orderNumber . ': ' . $e->getMessage());

            return $this->response->setStatusCode(502)->setJSON([
                'ok'      => false,
                'message' => 'Tidak dapat terhubung ke gateway pembayaran saat ini. Silakan coba lagi.',
                'csrf'    => csrf_hash(),
            ]);
        }
    }

    /**
     * Poll order payment status. Queries Midtrans Status API and applies
     * the result via PaymentService so localhost development works without webhooks.
     */
    public function status(string $orderNumber): ResponseInterface
    {
        $user   = session()->get('user') ?? [];
        $userId = (int) ($user['id'] ?? 0);

        $orderModel = model(OrderModel::class);
        $order      = $orderModel
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $order) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Pesanan tidak ditemukan.',
            ]);
        }

        /** @var MidtransService $midtrans */
        $midtrans       = service('midtrans');
        $db             = \Config\Database::connect();
        $paymentService = new PaymentService($db, new OrderService($db), $midtrans);
        $lockService    = new StockLockService($db, $midtrans, $paymentService);

        if ($order['status'] === OrderModel::STATUS_AWAITING_PAYMENT && ! empty($order['midtrans_order_id'])) {
            try {
                $gatewayPayload = $midtrans->getStatus($orderNumber);

                // Midtrans returns status_code 404 before buyer chooses a payment channel in Snap
                if (! empty($gatewayPayload['transaction_status'])) {
                    $paymentService->applyGatewayStatus($orderNumber, $gatewayPayload, 'status_api', true);
                }
            } catch (Throwable $e) {
                log_message('debug', sprintf(
                    'CheckoutController::status gateway poll for %s returned error: %s',
                    $orderNumber,
                    $e->getMessage()
                ));
            }
        }

        $order = $orderModel->find((int) $order['id']) ?: $order;

        if (
            $order['status'] === OrderModel::STATUS_AWAITING_PAYMENT
            && empty($order['paid_at'])
            && $order['expires_at'] < date('Y-m-d H:i:s')
        ) {
            $lockService->releaseExpired();
            $order = $orderModel->find((int) $order['id']) ?: $order;
        }

        $paid = in_array($order['status'], [
            OrderModel::STATUS_ORDER_CREATED,
            OrderModel::STATUS_SHIPPED,
            OrderModel::STATUS_COMPLETED,
        ], true);

        return $this->response->setStatusCode(200)->setJSON([
            'ok'                 => true,
            'order_number'       => $order['order_number'],
            'status'             => $order['status'],
            'status_label'       => OrderModel::statusLabel((string) $order['status']),
            'transaction_status' => $order['transaction_status'] ?? null,
            'payment_type'       => $order['payment_type'] ?? null,
            'paid'               => $paid,
            'expired'            => $order['status'] === OrderModel::STATUS_EXPIRED,
            'cancelled'          => $order['status'] === OrderModel::STATUS_CANCELLED,
            'redirect_url'       => site_url('orders?order=' . urlencode($orderNumber)),
        ]);
    }

    private function makeStockLockService(?MidtransService $midtrans = null): StockLockService
    {
        $db             = \Config\Database::connect();
        $midtrans       = $midtrans ?? service('midtrans');
        $paymentService = new PaymentService($db, new OrderService($db), $midtrans);

        return new StockLockService($db, $midtrans, $paymentService);
    }
}
