<?php

namespace App\Controllers\Admin;

use App\Models\OrderModel;
use App\Services\OrderService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class OrderController extends BaseAdminController
{
    public function index(): string
    {
        (new StockLockService(null, service('midtrans')))->releaseExpired();

        $statusFilter = trim((string) ($this->request->getGet('status') ?? 'all'));
        $allowed      = [
            'all',
            OrderModel::STATUS_AWAITING_PAYMENT,
            OrderModel::STATUS_ORDER_CREATED,
            OrderModel::STATUS_SHIPPED,
            OrderModel::STATUS_COMPLETED,
            OrderModel::STATUS_CANCELLED,
            OrderModel::STATUS_EXPIRED,
            'needs_refund',
        ];
        if (! in_array($statusFilter, $allowed, true)) {
            $statusFilter = 'all';
        }

        $orders = model(OrderModel::class)->getByStatus($statusFilter === 'all' ? null : $statusFilter);

        return view('admin/orders', [
            'title'          => 'Orders Fulfillment — PocketThrift Admin',
            'activeAdminNav' => 'orders',
            'stats'          => $this->getAdminStats(),
            'orders'         => $orders,
            'statusFilter'   => $statusFilter,
            'couriers'       => OrderService::COURIERS,
        ]);
    }

    public function ship(int $id): RedirectResponse
    {
        $courier        = trim((string) ($this->request->getPost('courier') ?? ''));
        $trackingNumber = trim((string) ($this->request->getPost('tracking_number') ?? ''));

        $res = (new OrderService())->transition($id, OrderModel::STATUS_SHIPPED, [
            'courier'         => $courier,
            'tracking_number' => $trackingNumber,
        ]);

        return redirect()->to('/admin/orders')->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function complete(int $id): RedirectResponse
    {
        $res = (new OrderService())->transition($id, OrderModel::STATUS_COMPLETED);

        return redirect()->to('/admin/orders')->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    /**
     * Serve legacy payment proof files privately from writable/uploads/proofs/ to authenticated admins.
     */
    public function proof(string $orderNumber): ResponseInterface
    {
        $order = model(OrderModel::class)->where('order_number', $orderNumber)->first();

        if (! $order || empty($order['payment_proof_path'])) {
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
