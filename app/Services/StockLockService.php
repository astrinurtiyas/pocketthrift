<?php

namespace App\Services;

use App\Models\ItemModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;

class StockLockService
{
    private BaseConnection $db;
    private ItemModel $itemModel;
    private OrderModel $orderModel;
    private OrderItemModel $orderItemModel;
    private MidtransService $midtransService;
    private PaymentService $paymentService;

    public function __construct(
        ?BaseConnection $db = null,
        ?MidtransService $midtransService = null,
        ?PaymentService $paymentService = null
    ) {
        $this->db              = $db ?? \Config\Database::connect();
        $this->itemModel       = model(ItemModel::class);
        $this->orderModel      = model(OrderModel::class);
        $this->orderItemModel  = model(OrderItemModel::class);
        $this->midtransService = $midtransService ?? new MidtransService();
        $this->paymentService  = $paymentService ?? new PaymentService($this->db, new OrderService($this->db), $this->midtransService);
    }

    public function lockMinutes(): int
    {
        return max(1, (int) (env('STOCK_LOCK_MINUTES') ?: 15));
    }

    public function shippingFlatFee(): int
    {
        return max(0, (int) (env('SHIPPING_FLAT_FEE') ?: 18000));
    }

    /**
     * Atomically lock all cart items for a user and create an awaiting_payment order.
     *
     * @param list<int> $itemIds
     *
     * @return array{
     *   ok: bool,
     *   order_number?: string,
     *   existing?: bool,
     *   failedItemId?: int,
     *   failedItemName?: string,
     *   message?: string
     * }
     */
    public function startCheckout(int $userId, array $itemIds): array
    {
        $this->releaseExpired();

        $now = date('Y-m-d H:i:s');

        // Reuse an existing unexpired unpaid awaiting_payment order for this buyer
        $existingOrder = $this->db->table('orders')
            ->where('user_id', $userId)
            ->where('status', OrderModel::STATUS_AWAITING_PAYMENT)
            ->where('paid_at IS NULL', null, false)
            ->where('expires_at >', $now)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($existingOrder) {
            return [
                'ok'           => true,
                'order_number' => $existingOrder['order_number'],
                'existing'     => true,
            ];
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $itemIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [
                'ok'      => false,
                'message' => 'Your bag has no available 1-of-1 items to checkout.',
            ];
        }

        $minutes   = $this->lockMinutes();
        $expiresAt = date('Y-m-d H:i:s', time() + ($minutes * 60));

        $this->db->transBegin();

        try {
            foreach ($cleanIds as $itemId) {
                // Atomic conditional update: never read-then-write, and never steal items
                // attached to an awaiting_payment order with a paid, settled, or still-valid gateway transaction.
                $this->db->query(
                    "UPDATE items
                     SET status = 'booked', booked_by = ?, booked_until = ?, updated_at = ?
                     WHERE id = ?
                       AND (
                         status = 'available'
                         OR (
                           status = 'booked'
                           AND booked_until IS NOT NULL
                           AND booked_until < ?
                           AND NOT EXISTS (
                             SELECT 1
                             FROM order_items oi
                             INNER JOIN orders o ON o.id = oi.order_id
                             WHERE oi.item_id = items.id
                               AND o.status = 'awaiting_payment'
                               AND (
                                 o.paid_at IS NOT NULL
                                 OR o.expires_at >= ?
                                 OR o.transaction_status IN ('settlement', 'capture')
                                 OR o.midtrans_order_id IS NOT NULL
                               )
                           )
                         )
                       )",
                    [$userId, $expiresAt, $now, $itemId, $now, $now]
                );

                if ($this->db->affectedRows() !== 1) {
                    $failedRow  = $this->db->table('items')->select('name')->where('id', $itemId)->get()->getRowArray();
                    $failedName = $failedRow['name'] ?? ('Item #' . $itemId);

                    $this->db->transRollback();

                    return [
                        'ok'             => false,
                        'failedItemId'   => $itemId,
                        'failedItemName' => $failedName,
                        'message'        => sprintf('Sorry, "%s" was just claimed by another shopper.', $failedName),
                    ];
                }
            }

            $lockedItems = $this->db->table('items')
                ->select('id, name, price')
                ->whereIn('id', $cleanIds)
                ->get()
                ->getResultArray();

            if (count($lockedItems) !== count($cleanIds)) {
                $this->db->transRollback();

                return [
                    'ok'      => false,
                    'message' => 'One or more items could not be locked. Please try again.',
                ];
            }

            $subtotal    = 0;
            foreach ($lockedItems as $row) {
                $subtotal += (int) $row['price'];
            }
            $shippingFee = $this->shippingFlatFee();
            $discount    = 0;
            $total       = $subtotal + $shippingFee - $discount;
            $orderNumber = $this->generateOrderNumberInTx();

            $this->db->table('orders')->insert([
                'order_number'    => $orderNumber,
                'user_id'         => $userId,
                'status'          => OrderModel::STATUS_AWAITING_PAYMENT,
                'recipient_name'  => '',
                'recipient_phone' => '',
                'address'         => '',
                'province'        => '',
                'city'            => '',
                'postal_code'     => '',
                'subtotal'        => $subtotal,
                'shipping_fee'    => $shippingFee,
                'discount'        => $discount,
                'total'           => $total,
                'courier'         => 'J&T Express',
                'expires_at'      => $expiresAt,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            $orderId = (int) $this->db->insertID();

            foreach ($lockedItems as $row) {
                $this->db->table('order_items')->insert([
                    'order_id'  => $orderId,
                    'item_id'   => (int) $row['id'],
                    'item_name' => $row['name'],
                    'price'     => (int) $row['price'],
                ]);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return [
                    'ok'      => false,
                    'message' => 'Unable to lock items for checkout right now. Please try again.',
                ];
            }

            $this->db->transCommit();

            return [
                'ok'           => true,
                'order_number' => $orderNumber,
                'existing'     => false,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'StockLockService::startCheckout failed: ' . $e->getMessage());

            return [
                'ok'      => false,
                'message' => 'Checkout lock failed due to a system error. Please try again.',
            ];
        }
    }

    /**
     * Release expired unpaid locks: marks awaiting_payment (paid_at IS NULL, expires_at < now)
     * as expired and returns their booked items back to available.
     *
     * Lock alignment: before expiring an order that has a midtrans_order_id, checks
     * MidtransService::getStatus() once and settles via PaymentService if already settled.
     */
    public function releaseExpired(): int
    {
        $now = date('Y-m-d H:i:s');

        $expiredOrders = $this->db->table('orders')
            ->select('id, order_number, midtrans_order_id')
            ->where('status', OrderModel::STATUS_AWAITING_PAYMENT)
            ->where('paid_at IS NULL', null, false)
            ->where('expires_at <', $now)
            ->get()
            ->getResultArray();

        $expiredOrderIds = [];

        foreach ($expiredOrders as $orderRow) {
            $orderId         = (int) $orderRow['id'];
            $orderNumber     = (string) $orderRow['order_number'];
            $midtransOrderId = trim((string) ($orderRow['midtrans_order_id'] ?? ''));

            if ($midtransOrderId !== '') {
                try {
                    $gatewayStatus = $this->midtransService->getStatus($orderNumber);

                    if (PaymentService::isSettledPayload($gatewayStatus)) {
                        $this->paymentService->applyGatewayStatus($orderNumber, $gatewayStatus, 'status_api', true);
                        continue;
                    }
                } catch (\Throwable $e) {
                    log_message('warning', sprintf(
                        'StockLockService::releaseExpired gateway status check failed for %s: %s; proceeding to expire.',
                        $orderNumber,
                        $e->getMessage()
                    ));
                }
            }

            $expiredOrderIds[] = $orderId;
        }

        $orphanItems = $this->db->table('items')
            ->select('id')
            ->where('status', ItemModel::STATUS_BOOKED)
            ->where('booked_until IS NOT NULL', null, false)
            ->where('booked_until <', $now)
            ->get()
            ->getResultArray();

        if ($expiredOrderIds === [] && $orphanItems === []) {
            return 0;
        }

        $this->db->transBegin();

        try {
            $releasedCount = 0;

            if ($expiredOrderIds !== []) {
                $this->db->table('orders')
                    ->whereIn('id', $expiredOrderIds)
                    ->where('status', OrderModel::STATUS_AWAITING_PAYMENT)
                    ->where('paid_at IS NULL', null, false)
                    ->update([
                        'status'     => OrderModel::STATUS_EXPIRED,
                        'updated_at' => $now,
                    ]);

                $releasedCount = $this->db->affectedRows();

                $orderItemRows = $this->db->table('order_items')
                    ->select('item_id')
                    ->whereIn('order_id', $expiredOrderIds)
                    ->get()
                    ->getResultArray();

                $itemIds = array_values(array_unique(array_map(
                    static fn (array $r): int => (int) $r['item_id'],
                    $orderItemRows
                )));

                if ($itemIds !== []) {
                    $this->db->table('items')
                        ->whereIn('id', $itemIds)
                        ->where('status', ItemModel::STATUS_BOOKED)
                        ->update([
                            'status'       => ItemModel::STATUS_AVAILABLE,
                            'booked_by'    => null,
                            'booked_until' => null,
                            'updated_at'   => $now,
                        ]);
                }
            }

            // Release any orphaned expired booked items that are NOT attached to a paid,
            // unexpired, or still-active gateway awaiting_payment order.
            if ($orphanItems !== []) {
                $protectedRows = $this->db->table('order_items')
                    ->select('order_items.item_id')
                    ->join('orders', 'orders.id = order_items.order_id')
                    ->where('orders.status', OrderModel::STATUS_AWAITING_PAYMENT)
                    ->groupStart()
                    ->where('orders.paid_at IS NOT NULL', null, false)
                    ->orWhere('orders.expires_at >=', $now)
                    ->orWhere('orders.midtrans_order_id IS NOT NULL', null, false)
                    ->groupEnd()
                    ->get()
                    ->getResultArray();

                $protectedIds = array_map(static fn (array $r): int => (int) $r['item_id'], $protectedRows);

                $orphanBuilder = $this->db->table('items')
                    ->where('status', ItemModel::STATUS_BOOKED)
                    ->where('booked_until IS NOT NULL', null, false)
                    ->where('booked_until <', $now);

                if ($protectedIds !== []) {
                    $orphanBuilder->whereNotIn('id', $protectedIds);
                }

                $orphanBuilder->update([
                    'status'       => ItemModel::STATUS_AVAILABLE,
                    'booked_by'    => null,
                    'booked_until' => null,
                    'updated_at'   => $now,
                ]);
            }

            $this->db->transCommit();

            return $releasedCount;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'StockLockService::releaseExpired failed: ' . $e->getMessage());

            return 0;
        }
    }

    /**
     * Submit shipping info and payment proof inside a transaction.
     * Rechecks ownership, awaiting_payment status, and non-expiration atomically.
     *
     * @param array{
     *   recipient_name: string,
     *   recipient_phone: string,
     *   address: string,
     *   province: string,
     *   city: string,
     *   postal_code: string,
     *   payment_method: string
     * } $data
     *
     * @return array{ok: bool, expired?: bool, message: string}
     */
    public function submitPayment(string $orderNumber, int $userId, array $data, string $proofPath): array
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            if ($this->db->DBDriver === 'MySQLi') {
                $order = $this->db->query(
                    'SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1 FOR UPDATE',
                    [$orderNumber, $userId]
                )->getRowArray();
            } else {
                $order = $this->db->table('orders')
                    ->where('order_number', $orderNumber)
                    ->where('user_id', $userId)
                    ->get()
                    ->getRowArray();
            }

            if (! $order) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Order not found.'];
            }

            if ($order['status'] !== OrderModel::STATUS_AWAITING_PAYMENT) {
                $this->db->transRollback();

                return [
                    'ok'      => false,
                    'expired' => $order['status'] === OrderModel::STATUS_EXPIRED,
                    'message' => 'This order can no longer be updated.',
                ];
            }

            if (! empty($order['paid_at'])) {
                $this->db->transRollback();

                return [
                    'ok'      => false,
                    'message' => 'Payment proof has already been submitted for this order.',
                ];
            }

            if ($order['expires_at'] < $now) {
                // Mark expired and release items atomically
                $this->db->table('orders')
                    ->where('id', (int) $order['id'])
                    ->update([
                        'status'     => OrderModel::STATUS_EXPIRED,
                        'updated_at' => $now,
                    ]);

                $itemRows = $this->db->table('order_items')
                    ->select('item_id')
                    ->where('order_id', (int) $order['id'])
                    ->get()
                    ->getResultArray();

                $itemIds = array_map(static fn (array $r): int => (int) $r['item_id'], $itemRows);
                if ($itemIds !== []) {
                    $this->db->table('items')
                        ->whereIn('id', $itemIds)
                        ->where('status', ItemModel::STATUS_BOOKED)
                        ->update([
                            'status'       => ItemModel::STATUS_AVAILABLE,
                            'booked_by'    => null,
                            'booked_until' => null,
                            'updated_at'   => $now,
                        ]);
                }

                $this->db->transCommit();

                return [
                    'ok'      => false,
                    'expired' => true,
                    'message' => 'Your 15-minute checkout lock has expired. Items were released back to the catalog.',
                ];
            }

            $this->db->table('orders')
                ->where('id', (int) $order['id'])
                ->update([
                    'recipient_name'     => $data['recipient_name'],
                    'recipient_phone'    => $data['recipient_phone'],
                    'address'            => $data['address'],
                    'province'           => $data['province'],
                    'city'               => $data['city'],
                    'postal_code'        => $data['postal_code'],
                    'payment_method'     => $data['payment_method'],
                    'payment_proof_path' => $proofPath,
                    'paid_at'            => $now,
                    'updated_at'         => $now,
                ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Failed to save payment proof.'];
            }

            $this->db->transCommit();

            return ['ok' => true, 'message' => 'Payment proof submitted!'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'StockLockService::submitPayment failed: ' . $e->getMessage());

            return ['ok' => false, 'message' => 'Failed to submit payment proof.'];
        }
    }

    /**
     * Generate sequential PKT-ORD-YYYY-0001 safely inside an active transaction.
     */
    private function generateOrderNumberInTx(): string
    {
        $year   = (int) date('Y');
        $prefix = sprintf('PKT-ORD-%04d-', $year);

        if ($this->db->DBDriver === 'MySQLi') {
            $latest = $this->db->query(
                'SELECT order_number FROM orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$prefix . '%']
            )->getRowArray();
        } else {
            $latest = $this->db->table('orders')
                ->select('order_number')
                ->like('order_number', $prefix, 'after')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
        }

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest['order_number'], $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
