<?php

namespace App\Controllers\Admin;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Services\StockLockService;

class DashboardController extends BaseAdminController
{
    public function index(): string
    {
        (new StockLockService())->releaseExpired();

        $stats      = $this->getAdminStats();
        $orderModel = model(OrderModel::class);

        $ordersNeedingAction = $orderModel
            ->select('orders.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->groupStart()
                ->groupStart()
                    ->where('orders.status', OrderModel::STATUS_AWAITING_PAYMENT)
                    ->where('orders.paid_at IS NOT NULL', null, false)
                ->groupEnd()
                ->orWhere('orders.status', OrderModel::STATUS_ORDER_CREATED)
            ->groupEnd()
            ->orderBy('orders.updated_at', 'DESC')
            ->findAll(8);

        $orderItemModel = model(OrderItemModel::class);
        foreach ($ordersNeedingAction as &$ord) {
            $ord['items'] = $orderItemModel->getByOrder((int) $ord['id']);
        }

        return view('admin/overview', [
            'title'               => 'Admin Overview — PocketThrift Vault',
            'activeAdminNav'      => 'overview',
            'stats'               => $stats,
            'ordersNeedingAction' => $ordersNeedingAction,
        ]);
    }
}
