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
        (new StockLockService())->releaseExpired();

        $statusFilter = trim((string) ($this->request->getGet('status') ?? 'all'));
        $allowed      = [
            'all',
            OrderModel::STATUS_AWAITING_PAYMENT,
            OrderModel::STATUS_ORDER_CREATED,
            OrderModel::STATUS_SHIPPED,
            OrderModel::STATUS_COMPLETED,
            OrderModel::STATUS_CANCELLED,
            OrderModel::STATUS_EXPIRED,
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

    public function confirm(int $id): RedirectResponse
    {
        $res = (new OrderService())->transition($id, OrderModel::STATUS_ORDER_CREATED);

        return redirect()->to('/admin/orders')->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function reject(int $id): RedirectResponse
    {
        $reason = trim((string) ($this->request->getPost('cancel_reason') ?? ''));
        $res    = (new OrderService())->transition($id, OrderModel::STATUS_CANCELLED, [
            'cancel_reason' => $reason,
        ]);

        return redirect()->to('/admin/orders')->with($res['ok'] ? 'success' : 'error', $res['message']);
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
