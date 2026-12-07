<?php

namespace App\Services;

use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Single idempotent entry point for applying payment gateway status updates
 * from both the Midtrans HTTP webhook and server-side Status API polling.
 */
class PaymentService
{
    private BaseConnection $db;
    private OrderService $orderService;
    private MidtransService $midtransService;

    public function __construct(
        ?BaseConnection $db = null,
        ?OrderService $orderService = null,
        ?MidtransService $midtransService = null
    ) {
        $this->db              = $db ?? \Config\Database::connect();
        $this->orderService    = $orderService ?? new OrderService($this->db);
        $this->midtransService = $midtransService ?? new MidtransService();
    }

    /**
     * Helper to determine whether a Midtrans payload represents a settled payment.
     *
     * @param array<string, mixed> $payload
     */
    public static function isSettledPayload(array $payload): bool
    {
        $txStatus    = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? '')));

        return $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');
    }

    /**
     * Apply a Midtrans transaction status notification or Status API response atomically.
     *
     * Runs inside a transaction with SELECT ... FOR UPDATE on the order, audits every call
     * to payment_notifications, verifies gross_amount === orders.total, and enforces the
     * 1-item = 1-stock invariant (including atomic late-settlement re-claim or needs_refund=1).
     *
     * @param array<string, mixed> $payload
     *
     * @return array{
     *   ok: bool,
     *   action: string,
     *   message: string,
     *   idempotent?: bool,
     *   amount_mismatch?: bool,
     *   needs_refund?: bool,
     *   order?: array<string, mixed>
     * }
     */
    public function applyGatewayStatus(
        string $orderNumber,
        array $payload,
        string $source = 'webhook',
        ?bool $signatureValid = null
    ): array {
        $orderNumber       = trim($orderNumber);
        $now               = date('Y-m-d H:i:s');
        $transactionStatus = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
        $fraudStatus       = strtolower(trim((string) ($payload['fraud_status'] ?? '')));
        $paymentType       = trim((string) ($payload['payment_type'] ?? ''));
        $transactionId     = trim((string) ($payload['transaction_id'] ?? ''));

        if ($signatureValid === null) {
            $signatureValid = $source === 'webhook'
                ? $this->midtransService->verifySignature($payload)
                : true;
        }

        $isSettled        = self::isSettledPayload($payload);
        $isPending        = ($transactionStatus === 'pending') || ($transactionStatus === 'capture' && $fraudStatus === 'challenge');
        $isCancelFailure  = in_array($transactionStatus, ['deny', 'cancel', 'failure'], true)
            || ($transactionStatus === 'capture' && $fraudStatus === 'deny');
        $isExpire         = ($transactionStatus === 'expire');
        $isPostSettlement = in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback'], true);

        $this->db->transBegin();

        try {
            if ($this->db->DBDriver === 'MySQLi') {
                $order = $this->db->query(
                    'SELECT * FROM orders WHERE order_number = ? LIMIT 1 FOR UPDATE',
                    [$orderNumber]
                )->getRowArray();
            } else {
                $order = $this->db->table('orders')
                    ->where('order_number', $orderNumber)
                    ->get()
                    ->getRowArray();
            }

            if (! $order) {
                $this->recordNotification(null, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                log_message('warning', sprintf(
                    'PaymentService::applyGatewayStatus [%s]: order %s not found (status=%s).',
                    $source,
                    $orderNumber,
                    $transactionStatus
                ));

                return [
                    'ok'      => false,
                    'action'  => 'not_found',
                    'message' => 'Order not found.',
                ];
            }

            $orderId       = (int) $order['id'];
            $currentStatus = (string) $order['status'];
            $expectedTotal = (int) $order['total'];

            // Verify gross_amount matches orders.total before any state change
            if (! $this->matchesOrderTotal($payload['gross_amount'] ?? null, $expectedTotal)) {
                $mismatchUpdate = ['updated_at' => $now];
                if ($transactionStatus !== '') {
                    $mismatchUpdate['transaction_status'] = mb_substr($transactionStatus, 0, 30);
                }
                if ($transactionId !== '') {
                    $mismatchUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                }
                if ($isSettled) {
                    $mismatchUpdate['needs_refund'] = 1;
                }

                $this->db->table('orders')->where('id', $orderId)->update($mismatchUpdate);
                $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                log_message('error', sprintf(
                    'PaymentService::applyGatewayStatus [%s]: gross_amount mismatch for %s (expected=%d, got=%s, tx_status=%s, needs_refund=%d).',
                    $source,
                    $orderNumber,
                    $expectedTotal,
                    is_scalar($payload['gross_amount'] ?? null) ? (string) $payload['gross_amount'] : 'missing',
                    $transactionStatus,
                    $isSettled ? 1 : 0
                ));

                $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                return [
                    'ok'              => false,
                    'action'          => 'amount_mismatch',
                    'amount_mismatch' => true,
                    'needs_refund'    => $isSettled,
                    'order'           => $updatedOrder ?: $order,
                    'message'         => 'Notification gross_amount does not match order total.',
                ];
            }

            // 1. SETTLED: settlement, or capture with fraud_status=accept
            if ($isSettled) {
                // Already paid / fulfilled -> idempotent no-op
                if (in_array($currentStatus, [
                    OrderModel::STATUS_ORDER_CREATED,
                    OrderModel::STATUS_SHIPPED,
                    OrderModel::STATUS_COMPLETED,
                ], true)) {
                    $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                    $this->db->transCommit();

                    return [
                        'ok'         => true,
                        'idempotent' => true,
                        'action'     => 'noop',
                        'order'      => $order,
                        'message'    => 'Order is already confirmed.',
                    ];
                }

                // Standard settlement from awaiting_payment -> order_created via OrderService
                if ($currentStatus === OrderModel::STATUS_AWAITING_PAYMENT) {
                    $metaUpdate = [
                        'paid_at'            => $order['paid_at'] ?: $now,
                        'midtrans_order_id'  => $order['midtrans_order_id'] ?: $orderNumber,
                        'transaction_status' => mb_substr($transactionStatus, 0, 30),
                        'updated_at'         => $now,
                    ];
                    if ($paymentType !== '') {
                        $cleanType                    = mb_substr($paymentType, 0, 40);
                        $metaUpdate['payment_type']   = $cleanType;
                        $metaUpdate['payment_method'] = $cleanType;
                    }
                    if ($transactionId !== '') {
                        $metaUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                    }

                    $this->db->table('orders')->where('id', $orderId)->update($metaUpdate);

                    $transition = $this->orderService->transition(
                        $orderId,
                        OrderModel::STATUS_ORDER_CREATED,
                        [],
                        true
                    );

                    if (! $transition['ok']) {
                        $this->db->transRollback();

                        return [
                            'ok'      => false,
                            'action'  => 'transition_failed',
                            'message' => $transition['message'],
                        ];
                    }

                    $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                    $this->db->transCommit();

                    return [
                        'ok'      => true,
                        'action'  => 'settled',
                        'order'   => $transition['order'] ?? $order,
                        'message' => 'Payment settled and order confirmed.',
                    ];
                }

                // LATE settlement on an already expired or cancelled order
                if (in_array($currentStatus, [OrderModel::STATUS_EXPIRED, OrderModel::STATUS_CANCELLED], true)) {
                    $itemRows = $this->db->table('order_items')
                        ->select('item_id')
                        ->where('order_id', $orderId)
                        ->orderBy('item_id', 'ASC')
                        ->get()
                        ->getResultArray();

                    $itemIds = array_values(array_unique(array_map(
                        static fn (array $r): int => (int) $r['item_id'],
                        $itemRows
                    )));

                    $useSavepoint = $this->db->DBDriver === 'MySQLi';
                    if ($useSavepoint) {
                        $this->db->query('SAVEPOINT sp_late_reclaim');
                    }

                    $allClaimed = $itemIds !== [];
                    foreach ($itemIds as $itemId) {
                        $this->db->query(
                            "UPDATE items
                             SET status = 'sold', sold_at = ?, booked_by = NULL, booked_until = NULL, updated_at = ?
                             WHERE id = ? AND status = 'available'",
                            [$now, $now, $itemId]
                        );

                        if ($this->db->affectedRows() !== 1) {
                            $allClaimed = false;
                            break;
                        }
                    }

                    if ($allClaimed) {
                        if ($useSavepoint) {
                            $this->db->query('RELEASE SAVEPOINT sp_late_reclaim');
                        }

                        $lateUpdate = [
                            'status'             => OrderModel::STATUS_ORDER_CREATED,
                            'paid_at'            => $now,
                            'confirmed_at'       => $now,
                            'midtrans_order_id'  => $order['midtrans_order_id'] ?: $orderNumber,
                            'transaction_status' => mb_substr($transactionStatus, 0, 30),
                            'needs_refund'       => 0,
                            'updated_at'         => $now,
                        ];
                        if ($paymentType !== '') {
                            $cleanType                    = mb_substr($paymentType, 0, 40);
                            $lateUpdate['payment_type']   = $cleanType;
                            $lateUpdate['payment_method'] = $cleanType;
                        }
                        if ($transactionId !== '') {
                            $lateUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                        }

                        $this->db->table('orders')->where('id', $orderId)->update($lateUpdate);
                        $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                        $this->db->transCommit();

                        $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                        log_message('info', sprintf(
                            'PaymentService::applyGatewayStatus [%s]: late settlement succeeded for %s; all %d item(s) re-claimed.',
                            $source,
                            $orderNumber,
                            count($itemIds)
                        ));

                        return [
                            'ok'           => true,
                            'action'       => 'late_settled',
                            'needs_refund' => false,
                            'order'        => $updatedOrder ?: $order,
                            'message'      => 'Late settlement succeeded; items re-claimed and order confirmed.',
                        ];
                    }

                    // Conflict: rollback partial item claims, keep order expired/cancelled, flag needs_refund=1
                    if ($useSavepoint) {
                        $this->db->query('ROLLBACK TO SAVEPOINT sp_late_reclaim');
                        $this->db->query('RELEASE SAVEPOINT sp_late_reclaim');
                    }

                    $conflictUpdate = [
                        'midtrans_order_id'  => $order['midtrans_order_id'] ?: $orderNumber,
                        'transaction_status' => mb_substr($transactionStatus, 0, 30),
                        'needs_refund'       => 1,
                        'updated_at'         => $now,
                    ];
                    if ($paymentType !== '') {
                        $conflictUpdate['payment_type'] = mb_substr($paymentType, 0, 40);
                    }
                    if ($transactionId !== '') {
                        $conflictUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                    }

                    $this->db->table('orders')->where('id', $orderId)->update($conflictUpdate);
                    $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                    $this->db->transCommit();

                    log_message('error', sprintf(
                        'PaymentService::applyGatewayStatus [%s]: late settlement conflict for %s (status=%s); item(s) unavailable, flagged needs_refund=1.',
                        $source,
                        $orderNumber,
                        $currentStatus
                    ));

                    $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                    return [
                        'ok'           => false,
                        'action'       => 'late_settlement_conflict',
                        'needs_refund' => true,
                        'order'        => $updatedOrder ?: $order,
                        'message'      => 'Late settlement could not re-claim all items; order flagged for refund.',
                    ];
                }
            }

            // 2. PENDING (or capture with fraud challenge): store transaction_status only; keep the lock
            if ($isPending) {
                $this->db->table('orders')
                    ->where('id', $orderId)
                    ->update([
                        'transaction_status' => mb_substr($transactionStatus, 0, 30),
                        'updated_at'         => $now,
                    ]);

                $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                return [
                    'ok'      => true,
                    'action'  => 'pending',
                    'order'   => $updatedOrder ?: $order,
                    'message' => 'Transaction status updated; stock lock retained.',
                ];
            }

            // 3. DENY / CANCEL / FAILURE: awaiting_payment -> cancelled, release booked items
            if ($isCancelFailure) {
                $metaUpdate = [
                    'transaction_status' => mb_substr($transactionStatus, 0, 30),
                    'updated_at'         => $now,
                ];
                if ($transactionId !== '') {
                    $metaUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                }
                if ($paymentType !== '') {
                    $metaUpdate['payment_type'] = mb_substr($paymentType, 0, 40);
                }
                $this->db->table('orders')->where('id', $orderId)->update($metaUpdate);

                $action = 'noop';
                if ($currentStatus === OrderModel::STATUS_AWAITING_PAYMENT) {
                    $transition = $this->orderService->transition(
                        $orderId,
                        OrderModel::STATUS_CANCELLED,
                        ['cancel_reason' => 'Midtrans payment ' . $transactionStatus],
                        true
                    );

                    if (! $transition['ok']) {
                        $this->db->transRollback();

                        return [
                            'ok'      => false,
                            'action'  => 'transition_failed',
                            'message' => $transition['message'],
                        ];
                    }
                    $action = 'cancelled';
                }

                $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                return [
                    'ok'         => true,
                    'idempotent' => $action === 'noop',
                    'action'     => $action,
                    'order'      => $updatedOrder ?: $order,
                    'message'    => $action === 'cancelled'
                        ? 'Order cancelled and reserved items released.'
                        : 'Order status unchanged.',
                ];
            }

            // 4. EXPIRE: awaiting_payment -> expired, release booked items
            if ($isExpire) {
                $metaUpdate = [
                    'transaction_status' => mb_substr($transactionStatus, 0, 30),
                    'updated_at'         => $now,
                ];
                if ($transactionId !== '') {
                    $metaUpdate['transaction_id'] = mb_substr($transactionId, 0, 64);
                }
                if ($paymentType !== '') {
                    $metaUpdate['payment_type'] = mb_substr($paymentType, 0, 40);
                }
                $this->db->table('orders')->where('id', $orderId)->update($metaUpdate);

                $action = 'noop';
                if ($currentStatus === OrderModel::STATUS_AWAITING_PAYMENT) {
                    $transition = $this->orderService->transition(
                        $orderId,
                        OrderModel::STATUS_EXPIRED,
                        [],
                        true
                    );

                    if (! $transition['ok']) {
                        $this->db->transRollback();

                        return [
                            'ok'      => false,
                            'action'  => 'transition_failed',
                            'message' => $transition['message'],
                        ];
                    }
                    $action = 'expired';
                }

                $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                return [
                    'ok'         => true,
                    'idempotent' => $action === 'noop',
                    'action'     => $action,
                    'order'      => $updatedOrder ?: $order,
                    'message'    => $action === 'expired'
                        ? 'Order expired and reserved items released.'
                        : 'Order status unchanged.',
                ];
            }

            // 5. REFUND / PARTIAL_REFUND / CHARGEBACK: store transaction_status, log it, change nothing else
            if ($isPostSettlement) {
                $this->db->table('orders')
                    ->where('id', $orderId)
                    ->update([
                        'transaction_status' => mb_substr($transactionStatus, 0, 30),
                        'updated_at'         => $now,
                    ]);

                $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
                $this->db->transCommit();

                log_message('warning', sprintf(
                    'PaymentService::applyGatewayStatus [%s]: post-settlement event "%s" recorded for order %s (status=%s unchanged).',
                    $source,
                    $transactionStatus,
                    $orderNumber,
                    $currentStatus
                ));

                $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

                return [
                    'ok'      => true,
                    'action'  => 'post_settlement_logged',
                    'order'   => $updatedOrder ?: $order,
                    'message' => 'Post-settlement gateway status logged.',
                ];
            }

            // Unrecognized transaction_status -> audit and leave state unchanged
            $this->recordNotification($orderId, $orderNumber, $transactionStatus, $signatureValid, $payload, $now);
            $this->db->transCommit();

            log_message('warning', sprintf(
                'PaymentService::applyGatewayStatus [%s]: unrecognized transaction_status "%s" for order %s.',
                $source,
                $transactionStatus,
                $orderNumber
            ));

            return [
                'ok'      => false,
                'action'  => 'unhandled',
                'order'   => $order,
                'message' => 'Unhandled transaction status.',
            ];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'PaymentService::applyGatewayStatus failed: ' . $e->getMessage());

            return [
                'ok'      => false,
                'action'  => 'error',
                'message' => 'Database error while applying gateway status.',
            ];
        }
    }

    /**
     * Exact comparison between Midtrans gross_amount (often formatted as "358000.00")
     * and integer Rupiah orders.total.
     */
    private function matchesOrderTotal(mixed $rawGrossAmount, int $expectedTotal): bool
    {
        if ($rawGrossAmount === null || is_array($rawGrossAmount) || is_object($rawGrossAmount) || is_bool($rawGrossAmount)) {
            return false;
        }

        $raw = trim((string) $rawGrossAmount);
        if ($raw === '' || ! is_numeric($raw)) {
            return false;
        }

        return abs((float) $raw - (float) $expectedTotal) < 0.0001;
    }

    /**
     * Strip any unexpected secret/credential keys before persisting to payment_notifications.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public static function sanitizePayloadForAudit(array $payload): array
    {
        $blockedKeys = ['server_key', 'client_key', 'authorization', 'api_key', 'password', 'secret', 'secret_key'];
        $clean       = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $blockedKeys, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? self::sanitizePayloadForAudit($value) : $value;
        }

        return $clean;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function recordNotification(
        ?int $orderId,
        string $orderNumber,
        string $transactionStatus,
        bool $signatureValid,
        array $payload,
        string $now
    ): void {
        $sanitized = self::sanitizePayloadForAudit($payload);
        $encoded   = json_encode($sanitized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            $encoded = '{}';
        }

        $this->db->table('payment_notifications')->insert([
            'order_id'           => $orderId,
            'order_number'       => mb_substr($orderNumber, 0, 30),
            'transaction_status' => $transactionStatus !== '' ? mb_substr($transactionStatus, 0, 30) : null,
            'signature_valid'    => $signatureValid ? 1 : 0,
            'payload'            => $encoded,
            'created_at'         => $now,
        ]);
    }
}
