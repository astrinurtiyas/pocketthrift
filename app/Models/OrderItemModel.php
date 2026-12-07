<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table            = 'order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'order_id',
        'item_id',
        'item_name',
        'price',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'order_id'  => 'required|is_natural_no_zero',
        'item_id'   => 'required|is_natural_no_zero',
        'item_name' => 'required|max_length[160]',
        'price'     => 'required|integer|greater_than[0]',
    ];

    public function getByOrder(int $orderId): array
    {
        return $this->select('order_items.*, items.sku, items.slug, items.size, items.image_front, items.condition_grade')
            ->join('items', 'items.id = order_items.item_id', 'left')
            ->where('order_items.order_id', $orderId)
            ->findAll();
    }
}
