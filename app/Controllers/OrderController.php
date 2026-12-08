<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class OrderController extends BaseController
{
    public function index(): string
    {
        $user         = session()->get('user');
        $userId       = (int) ($user['id'] ?? 0);
        $statusFilter = $this->request->getGet('status');
        $selectedCode = trim((string) ($this->request->getGet('order') ?? ''));

        /** @var MidtransService $midtrans */
        $midtrans = service('midtrans');
        (new StockLockService(null, $midtrans))->releaseExpired();

        $orderModel = model(OrderModel::class);
        $allOrders  = $orderModel->getByUser($userId);

        $filteredOrders = $allOrders;
        if ($statusFilter && $statusFilter !== 'all') {
            $filteredOrders = array_values(array_filter(
                $allOrders,
                static fn (array $o): bool => $o['status'] === $statusFilter
            ));
        }

        $selectedOrder = null;
        if ($selectedCode !== '') {
            foreach ($allOrders as $o) {
                if ($o['order_number'] === $selectedCode) {
                    $selectedOrder = $o;
                    break;
                }
            }
        }
        if (! $selectedOrder && ! empty($filteredOrders)) {
            $selectedOrder = $filteredOrders[0];
        } elseif (! $selectedOrder && ! empty($allOrders)) {
            $selectedOrder = $allOrders[0];
        }

        $counts = [
            'all'              => count($allOrders),
            'awaiting_payment' => 0,
            'order_created'    => 0,
            'shipped'          => 0,
            'completed'        => 0,
        ];
        foreach ($allOrders as $o) {
            if (isset($counts[$o['status']])) {
                $counts[$o['status']]++;
            }
        }

        return view('pages/orders', [
            'title'             => 'Pesanan Saya — PocketThrift Koleksi 1-of-1',
            'metaDescription'   => 'Pantau status pembayaran, pengiriman, dan penerimaan pesanan preloved 1-of-1 kamu.',
            'activeNav'         => 'orders',
            'orders'            => $filteredOrders,
            'selectedOrder'     => $selectedOrder,
            'statusFilter'      => $statusFilter ?: 'all',
            'counts'            => $counts,
            'serverNowMs'       => (int) round(microtime(true) * 1000),
            'midtransClientKey' => $midtrans->getClientKey(),
            'midtransSnapJsUrl' => $midtrans->snapJsUrl(),
        ]);
    }

    public function show(string $orderNumber): string|ResponseInterface
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        /** @var MidtransService $midtrans */
        $midtrans = service('midtrans');
        (new StockLockService(null, $midtrans))->releaseExpired();

        $orderModel = model(OrderModel::class);
        $orderRow   = $orderModel
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $orderRow) {
            return $this->response->setStatusCode(404)->setBody(view('pages/not_found', [
                'title'         => 'Pesanan Tidak Ditemukan — PocketThrift',
                'activeNav'     => 'orders',
                'requestedSlug' => $orderNumber,
            ]));
        }

        $order       = $orderModel->getWithItems((int) $orderRow['id']);
        $serverNowMs = (int) round(microtime(true) * 1000);

        if ($this->request->isAJAX()) {
            return view('partials/order_detail', [
                'order'       => $order,
                'serverNowMs' => $serverNowMs,
            ]);
        }

        $allOrders = $orderModel->getByUser($userId);

        $counts = [
            'all'              => count($allOrders),
            'awaiting_payment' => 0,
            'order_created'    => 0,
            'shipped'          => 0,
            'completed'        => 0,
        ];
        foreach ($allOrders as $o) {
            if (isset($counts[$o['status']])) {
                $counts[$o['status']]++;
            }
        }

        return view('pages/orders', [
            'title'             => 'Pesanan ' . $orderNumber . ' — PocketThrift',
            'metaDescription'   => 'Detail pesanan dan pelacakan pengiriman di PocketThrift.',
            'activeNav'         => 'orders',
            'orders'            => $allOrders,
            'selectedOrder'     => $order,
            'statusFilter'      => 'all',
            'counts'            => $counts,
            'serverNowMs'       => $serverNowMs,
            'midtransClientKey' => $midtrans->getClientKey(),
            'midtransSnapJsUrl' => $midtrans->snapJsUrl(),
        ]);
    }

    public function complete(string $orderNumber): RedirectResponse|ResponseInterface
    {
        $user   = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $orderModel = model(OrderModel::class);
        $order      = $orderModel
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $order) {
            return $this->response->setStatusCode(404)->setBody(view('pages/not_found', [
                'title'     => 'Pesanan Tidak Ditemukan — PocketThrift',
                'activeNav' => 'orders',
            ]));
        }

        $res = (new OrderService())->transition((int) $order['id'], OrderModel::STATUS_COMPLETED);

        if (! $res['ok']) {
            return redirect()->to('/orders?order=' . urlencode($orderNumber))
                ->with('error', $res['message']);
        }

        return redirect()->to('/orders?order=' . urlencode($orderNumber))
            ->with('success', 'Pesanan dikonfirmasi diterima. Terima kasih sudah belanja koleksi 1-of-1 di PocketThrift!');
    }

    /**
     * Serve uploaded payment proof privately from writable/uploads/proofs/
     * ONLY to the order owner or an admin user (403 otherwise).
     */
    public function proof(string $orderNumber): ResponseInterface
    {
        $user    = session()->get('user');
        $userId  = (int) ($user['id'] ?? 0);
        $isAdmin = ($user['role'] ?? '') === UserModel::ROLE_ADMIN;

        $order = model(OrderModel::class)->where('order_number', $orderNumber)->first();

        if (! $order) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        if (! $isAdmin && (int) $order['user_id'] !== $userId) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        if (empty($order['payment_proof_path'])) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $filename = basename((string) $order['payment_proof_path']);
        $fullPath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'proofs' . DIRECTORY_SEPARATOR . $filename;

        if (! is_file($fullPath)) {
            return $this->response->setStatusCode(404)->setBody('File missing');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? (finfo_file($finfo, $fullPath) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($finfo) {
            finfo_close($finfo);
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
