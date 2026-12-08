<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_ORDER_CREATED    = 'order_created';
    public const STATUS_SHIPPED          = 'shipped';
    public const STATUS_COMPLETED        = 'completed';
    public const STATUS_CANCELLED        = 'cancelled';
    public const STATUS_EXPIRED          = 'expired';

    public const STATUS_LABELS = [
        self::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
        self::STATUS_ORDER_CREATED    => 'Pesanan Dibuat',
        self::STATUS_SHIPPED          => 'Dikirim',
        self::STATUS_COMPLETED        => 'Selesai',
        self::STATUS_CANCELLED        => 'Dibatalkan',
        self::STATUS_EXPIRED          => 'Kedaluwarsa',
    ];

    public const PAYMENT_BCA  = 'bca';
    public const PAYMENT_QRIS = 'qris';

    public const PAYMENT_LABELS = [
        'bca'               => 'Transfer Bank BCA (Manual)',
        'qris'              => 'QRIS',
        'bank_transfer'     => 'Virtual Account / Transfer Bank',
        'echannel'          => 'Mandiri Bill Payment',
        'permata'           => 'Virtual Account Permata',
        'gopay'             => 'GoPay',
        'shopeepay'         => 'ShopeePay',
        'credit_card'       => 'Kartu Kredit / Debit',
        'cstore'            => 'Minimarket',
        'akulaku'           => 'Akulaku PayLater',
        'kredivo'           => 'Kredivo',
        'bca_klikpay'       => 'BCA KlikPay',
        'bri_epay'          => 'BRI e-Pay',
        'cimb_clicks'       => 'OCTO Clicks',
        'danamon_online'    => 'Danamon Online',
        'uob_ezpay'         => 'UOB EZ Pay',
    ];

    public const TRANSACTION_STATUS_LABELS = [
        'settlement'     => 'Lunas',
        'capture'        => 'Berhasil',
        'pending'        => 'Menunggu Pembayaran',
        'deny'           => 'Ditolak',
        'cancel'         => 'Dibatalkan',
        'expire'         => 'Kedaluwarsa',
        'failure'        => 'Gagal',
        'refund'         => 'Dana Dikembalikan',
        'partial_refund' => 'Pengembalian Sebagian',
        'chargeback'     => 'Sanggahan (Chargeback)',
    ];

    protected $table            = 'orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'order_number',
        'midtrans_order_id',
        'user_id',
        'status',
        'recipient_name',
        'recipient_phone',
        'address',
        'province',
        'city',
        'postal_code',
        'subtotal',
        'shipping_fee',
        'discount',
        'total',
        'payment_method',
        'payment_proof_path',
        'snap_token',
        'payment_type',
        'transaction_id',
        'transaction_status',
        'needs_refund',
        'paid_at',
        'confirmed_at',
        'courier',
        'tracking_number',
        'shipped_at',
        'completed_at',
        'cancel_reason',
        'expires_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'order_number'       => 'required|max_length[30]',
        'user_id'            => 'required|is_natural_no_zero',
        'status'             => 'in_list[awaiting_payment,order_created,shipped,completed,cancelled,expired]',
        'recipient_name'     => 'required|max_length[120]',
        'recipient_phone'    => 'required|max_length[30]',
        'address'            => 'required',
        'province'           => 'required|max_length[80]',
        'city'               => 'required|max_length[80]',
        'postal_code'        => 'required|max_length[15]',
        'subtotal'           => 'required|integer',
        'shipping_fee'       => 'required|integer',
        'discount'           => 'permit_empty|integer',
        'total'              => 'required|integer',
        'payment_method'     => 'permit_empty|max_length[40]',
        'payment_type'       => 'permit_empty|max_length[40]',
        'transaction_status' => 'permit_empty|max_length[30]',
        'needs_refund'       => 'permit_empty|in_list[0,1]',
        'expires_at'         => 'required',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    /**
     * Human-readable label for a payment gateway payment_type or legacy payment_method.
     */
    public static function paymentLabel(?string $paymentType, ?string $paymentMethod = null): string
    {
        $raw = trim((string) ($paymentType ?: $paymentMethod ?: ''));
        if ($raw === '') {
            return 'Midtrans Snap';
        }

        $key = strtolower($raw);
        if (isset(self::PAYMENT_LABELS[$key])) {
            return self::PAYMENT_LABELS[$key];
        }

        return ucwords(str_replace('_', ' ', $key));
    }

    public static function transactionStatusLabel(?string $transactionStatus): string
    {
        $raw = strtolower(trim((string) ($transactionStatus ?? '')));
        if ($raw === '') {
            return '—';
        }

        return self::TRANSACTION_STATUS_LABELS[$raw] ?? ucwords(str_replace('_', ' ', $raw));
    }

    /**
     * Fetch a single order along with its line items and current item metadata.
     */
    public function getWithItems(int $orderId): ?array
    {
        $order = $this->select('orders.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->where('orders.id', $orderId)
            ->first();

        if (! $order) {
            return null;
        }

        $order['items'] = model(OrderItemModel::class)->getByOrder($orderId);

        return $order;
    }

    /**
     * Fetch all orders belonging to a user, optionally filtered by status.
     */
    public function getByUser(int $userId, ?string $status = null): array
    {
        $builder = $this->where('user_id', $userId);

        if ($status !== null && $status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }

        $orders = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll();

        $orderItemModel = model(OrderItemModel::class);
        foreach ($orders as &$order) {
            $order['items'] = $orderItemModel->getByOrder((int) $order['id']);
        }

        return $orders;
    }

    /**
     * Fetch orders by status (or all when null) for admin fulfillment.
     * Supports special filters:
     * - 'awaiting_payment': unpaid orders with an active lock (paid_at IS NULL AND expires_at >= now)
     * - 'needs_refund': orders flagged with needs_refund = 1
     */
    public function getByStatus(?string $status = null): array
    {
        $builder = $this->select('orders.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = orders.user_id', 'left');

        if ($status === 'needs_refund') {
            $builder->where('orders.needs_refund', 1);
        } elseif ($status === self::STATUS_AWAITING_PAYMENT) {
            $builder->where('orders.status', self::STATUS_AWAITING_PAYMENT)
                ->where('orders.paid_at IS NULL', null, false)
                ->where('orders.expires_at >=', date('Y-m-d H:i:s'));
        } elseif ($status !== null && $status !== '' && $status !== 'all') {
            $builder->where('orders.status', $status);
        }

        $orders = $builder->orderBy('orders.created_at', 'DESC')->orderBy('orders.id', 'DESC')->findAll();

        $orderItemModel = model(OrderItemModel::class);
        foreach ($orders as &$order) {
            $order['items'] = $orderItemModel->getByOrder((int) $order['id']);
        }

        return $orders;
    }

    /**
     * Generate the next sequential order number for the current year: PKT-ORD-YYYY-0001.
     */
    public function generateOrderNumber(?int $year = null): string
    {
        $year   = $year ?? (int) date('Y');
        $prefix = sprintf('PKT-ORD-%04d-', $year);

        $latest = $this->select('order_number')
            ->like('order_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest['order_number'], $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
