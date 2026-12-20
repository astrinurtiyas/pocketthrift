<?php

namespace App\Controllers\Admin;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Services\ReportService;
use App\Services\StockLockService;

class DashboardController extends BaseAdminController
{
    public function index(): string
    {
        (new StockLockService(null, service('midtrans')))->releaseExpired();

        $stats          = $this->getAdminStats();
        $orderModel     = model(OrderModel::class);
        $orderItemModel = model(OrderItemModel::class);

        $ordersNeedingAction = $orderModel
            ->select('orders.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->groupStart()
                ->where('orders.status', OrderModel::STATUS_ORDER_CREATED)
                ->orWhere('orders.needs_refund', 1)
            ->groupEnd()
            ->orderBy('orders.needs_refund', 'DESC')
            ->orderBy('orders.updated_at', 'DESC')
            ->findAll(8);

        foreach ($ordersNeedingAction as &$ord) {
            $ord['items'] = $orderItemModel->getByOrder((int) $ord['id']);
        }
        unset($ord);

        $needsRefundOrders = $orderModel->getByStatus('needs_refund');
        $monthToDate       = (new ReportService())->getMonthToDateSummary();

        return view('admin/overview', [
            'title'               => 'Admin Overview — PocketThrift Vault',
            'activeAdminNav'      => 'overview',
            'stats'               => $stats,
            'ordersNeedingAction' => $ordersNeedingAction,
            'needsRefundOrders'   => $needsRefundOrders,
            'monthToDate'         => $monthToDate,
        ]);
    }
}
