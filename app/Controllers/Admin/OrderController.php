<?php

namespace App\Controllers\Admin;

use App\Models\OrderModel;
use App\Services\OrderService;
use App\Services\StockLockService;
use CodeIgniter\HTTP\RedirectResponse;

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
}
