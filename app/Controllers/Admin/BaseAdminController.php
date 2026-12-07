<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ItemModel;
use App\Models\OrderModel;

abstract class BaseAdminController extends BaseController
{
    /**
     * Common live counts for the admin sidebar navigation.
     *
     * @return array{
     *   totalProducts: int,
     *   availableItems: int,
     *   bookedItems: int,
     *   soldItems: int,
     *   awaitingVerifyOrders: int,
     *   needShippingOrders: int,
     *   completedOrders: int,
     *   actionOrdersTotal: int,
     *   totalCategories: int
     * }
     */
    protected function getAdminStats(): array
    {
        $itemCounts     = model(ItemModel::class)->getStatusCounts();
        $orderModel     = model(OrderModel::class);
        $categoryCount  = model(CategoryModel::class)->countAllResults();

        $awaitingVerify = $orderModel
            ->where('status', OrderModel::STATUS_AWAITING_PAYMENT)
            ->where('paid_at IS NOT NULL', null, false)
            ->countAllResults();

        $needShipping = $orderModel
            ->where('status', OrderModel::STATUS_ORDER_CREATED)
            ->countAllResults();

        $completed = $orderModel
            ->where('status', OrderModel::STATUS_COMPLETED)
            ->countAllResults();

        return [
            'totalProducts'        => $itemCounts['total'],
            'availableItems'       => $itemCounts['available'],
            'bookedItems'          => $itemCounts['booked'],
            'soldItems'            => $itemCounts['sold'],
            'awaitingVerifyOrders' => (int) $awaitingVerify,
            'needShippingOrders'   => (int) $needShipping,
            'completedOrders'      => (int) $completed,
            'actionOrdersTotal'    => (int) $awaitingVerify + (int) $needShipping,
            'totalCategories'      => (int) $categoryCount,
        ];
    }
}
