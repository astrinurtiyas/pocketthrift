<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentNotificationModel extends Model
{
    protected $table            = 'payment_notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'order_id',
        'order_number',
        'transaction_status',
        'signature_valid',
        'payload',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Fetch audit trail rows for a given order number, newest first.
     */
    public function getByOrderNumber(string $orderNumber): array
    {
        return $this->where('order_number', $orderNumber)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
