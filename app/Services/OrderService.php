<?php

namespace App\Services;

use App\Models\ItemModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;

class OrderService
{
    public const COURIERS = [
        'J&T Express',
        'JNE',
        'SiCepat',
        'AnterAja',
    ];

    public const ALLOWED_TRANSITIONS = [
        OrderModel::STATUS_AWAITING_PAYMENT => [
            OrderModel::STATUS_ORDER_CREATED,
            OrderModel::STATUS_CANCELLED,
            OrderModel::STATUS_EXPIRED,
        ],
        OrderModel::STATUS_ORDER_CREATED => [
            OrderModel::STATUS_SHIPPED,
        ],
        OrderModel::STATUS_SHIPPED => [
            OrderModel::STATUS_COMPLETED,
        ],
        OrderModel::STATUS_COMPLETED => [],
        OrderModel::STATUS_CANCELLED => [],
        OrderModel::STATUS_EXPIRED   => [],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
    }

    /**
     * Central state machine for all order status transitions.
     *
     * @param array<string, mixed> $payload
     * @param bool                 $useExistingTransaction Set true when called inside an outer DB transaction (e.g. PaymentService).
     *
     * @return array{ok: bool, message: string, idempotent?: bool, order?: array}
     */
    public function transition(
        int $orderId,
        string $targetStatus,
        array $payload = [],
        bool $useExistingTransaction = false
    ): array {
        $now = date('Y-m-d H:i:s');

        if (! $useExistingTransaction) {
            $this->db->transBegin();
        }

        try {
            if ($this->db->DBDriver === 'MySQLi') {
                $order = $this->db->query('SELECT * FROM orders WHERE id = ? LIMIT 1 FOR UPDATE', [$orderId])->getRowArray();
            } else {
                $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
            }

            if (! $order) {
                if (! $useExistingTransaction) {
                    $this->db->transRollback();
                }

                return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
            }

            $currentStatus = (string) $order['status'];

            // Idempotent guard: clicking confirm/reject/ship/complete twice returns OK without duplicating side effects
            if ($currentStatus === $targetStatus) {
                if (! $useExistingTransaction) {
                    $this->db->transRollback();
                }

                return [
                    'ok'         => true,
                    'idempotent' => true,
                    'message'    => 'Status pesanan sudah ' . OrderModel::statusLabel($targetStatus) . '.',
                    'order'      => $order,
                ];
            }

            if (! $this->canTransition($currentStatus, $targetStatus)) {
                if (! $useExistingTransaction) {
                    $this->db->transRollback();
                }

                return [
                    'ok'      => false,
                    'message' => sprintf('Perubahan status tidak valid dari "%s" ke "%s".', $currentStatus, $targetStatus),
                ];
            }

            $orderItemRows = $this->db->table('order_items')
                ->select('item_id')
                ->where('order_id', $orderId)
                ->get()
                ->getResultArray();
            $itemIds = array_values(array_unique(array_map(
                static fn (array $r): int => (int) $r['item_id'],
                $orderItemRows
            )));

            $orderUpdate = [
                'status'     => $targetStatus,
                'updated_at' => $now,
            ];

            if ($targetStatus === OrderModel::STATUS_ORDER_CREATED) {
                $paidAt = $order['paid_at'] ?? null;
                if (empty($paidAt) && ! empty($payload['paid_at'])) {
                    $paidAt                 = (string) $payload['paid_at'];
                    $orderUpdate['paid_at'] = $paidAt;
                }

                if (empty($paidAt)) {
                    if (! $useExistingTransaction) {
                        $this->db->transRollback();
                    }

                    return [
                        'ok'      => false,
                        'message' => 'Tidak dapat mengonfirmasi pesanan sebelum pembayaran tercatat.',
                    ];
                }

                $orderUpdate['confirmed_at'] = $now;

                if ($itemIds !== []) {
                    $this->db->table('items')
                        ->whereIn('id', $itemIds)
                        ->update([
                            'status'       => ItemModel::STATUS_SOLD,
                            'sold_at'      => $now,
                            'booked_by'    => null,
                            'booked_until' => null,
                            'updated_at'   => $now,
                        ]);
                }
            } elseif ($targetStatus === OrderModel::STATUS_CANCELLED || $targetStatus === OrderModel::STATUS_EXPIRED) {
                if ($targetStatus === OrderModel::STATUS_CANCELLED && isset($payload['cancel_reason'])) {
                    $reason = trim((string) $payload['cancel_reason']);
                    if ($reason !== '') {
                        $orderUpdate['cancel_reason'] = mb_substr($reason, 0, 255);
                    }
                }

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
            } elseif ($targetStatus === OrderModel::STATUS_SHIPPED) {
                $courier        = trim((string) ($payload['courier'] ?? ''));
                $trackingNumber = trim((string) ($payload['tracking_number'] ?? ''));

                if ($courier === '' || ! in_array($courier, self::COURIERS, true)) {
                    if (! $useExistingTransaction) {
                        $this->db->transRollback();
                    }

                    return ['ok' => false, 'message' => 'Silakan pilih jasa kurir yang valid.'];
                }

                if ($trackingNumber === '') {
                    if (! $useExistingTransaction) {
                        $this->db->transRollback();
                    }

                    return ['ok' => false, 'message' => 'Nomor resi pengiriman wajib diisi.'];
                }

                $orderUpdate['courier']         = $courier;
                $orderUpdate['tracking_number'] = mb_substr($trackingNumber, 0, 60);
                $orderUpdate['shipped_at']      = $now;
            } elseif ($targetStatus === OrderModel::STATUS_COMPLETED) {
                $orderUpdate['completed_at'] = $now;
            }

            $this->db->table('orders')->where('id', $orderId)->update($orderUpdate);

            if (! $useExistingTransaction) {
                if ($this->db->transStatus() === false) {
                    $this->db->transRollback();

                    return ['ok' => false, 'message' => 'Gagal memperbarui status pesanan.'];
                }

                $this->db->transCommit();
            }

            $updatedOrder = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

            return [
                'ok'      => true,
                'message' => 'Status pesanan diperbarui menjadi ' . OrderModel::statusLabel($targetStatus) . '.',
                'order'   => $updatedOrder ?: $order,
            ];
        } catch (\Throwable $e) {
            if ($useExistingTransaction) {
                throw $e;
            }

            $this->db->transRollback();
            log_message('error', 'OrderService::transition failed: ' . $e->getMessage());

            return ['ok' => false, 'message' => 'Terjadi kendala database saat memperbarui pesanan.'];
        }
    }
}
