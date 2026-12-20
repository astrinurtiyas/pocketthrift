<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    protected $table            = 'admins';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'username',
        'name',
        'password_hash',
        'is_active',
        'failed_attempts',
        'locked_until',
        'last_login_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'username'        => 'required|min_length[3]|max_length[50]|regex_match[/^[a-z0-9_.-]{3,50}$/]',
        'name'            => 'required|min_length[1]|max_length[120]',
        'password_hash'   => 'required|max_length[255]',
        'is_active'       => 'in_list[0,1]',
        'failed_attempts' => 'is_natural',
    ];

    public function findByUsername(string $username): ?array
    {
        $normalized = strtolower(trim($username));
        if ($normalized === '') {
            return null;
        }

        return $this->where('username', $normalized)->first();
    }
}
