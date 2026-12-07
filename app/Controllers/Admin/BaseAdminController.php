<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderModel;

abstract class BaseAdminController extends BaseController
{
    /**
     * Common live counts for the admin sidebar navigation and overview cards.
     *
     * @return array{
     *   totalProducts: int,
     *   availableItems: int,
     *   bookedItems: int,
     *   soldItems: int,
     *   awaitingPaymentOrders: int,
     *   needShippingOrders: int,
     *   completedOrders: int,
     *   needsRefundOrders: int,
     *   actionOrdersTotal: int,
     *   totalCategories: int
     * }
     */
    protected function getAdminStats(): array
    {
        $itemCounts    = model(ItemModel::class)->getStatusCounts();
        $orderModel    = model(OrderModel::class);
        $categoryCount = model(CategoryModel::class)->countAllResults();
        $now           = date('Y-m-d H:i:s');

        $awaitingPayment = $orderModel
            ->where('status', OrderModel::STATUS_AWAITING_PAYMENT)
            ->where('paid_at IS NULL', null, false)
            ->where('expires_at >=', $now)
            ->countAllResults();

        $needShipping = $orderModel
            ->where('status', OrderModel::STATUS_ORDER_CREATED)
            ->countAllResults();

        $completed = $orderModel
            ->where('status', OrderModel::STATUS_COMPLETED)
            ->countAllResults();

        $needsRefund = $orderModel
            ->where('needs_refund', 1)
            ->countAllResults();

        return [
            'totalProducts'         => $itemCounts['total'],
            'availableItems'        => $itemCounts['available'],
            'bookedItems'           => $itemCounts['booked'],
            'soldItems'             => $itemCounts['sold'],
            'awaitingPaymentOrders' => (int) $awaitingPayment,
            'needShippingOrders'    => (int) $needShipping,
            'completedOrders'       => (int) $completed,
            'needsRefundOrders'     => (int) $needsRefund,
            'actionOrdersTotal'     => (int) $needShipping + (int) $needsRefund,
            'totalCategories'       => (int) $categoryCount,
        ];
    }
}
