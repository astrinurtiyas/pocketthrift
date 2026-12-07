<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table            = 'categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'slug',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'name' => 'required|max_length[80]',
        'slug' => 'required|alpha_dash|max_length[100]',
    ];

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }

    /**
     * Return all categories ordered by id with count of available 1-of-1 items.
     */
    public function getWithAvailableCounts(): array
    {
        return $this->select("categories.*, COUNT(CASE WHEN items.status = 'available' THEN 1 END) AS available_count")
            ->join('items', 'items.category_id = categories.id', 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.id', 'ASC')
            ->findAll();
    }
}
