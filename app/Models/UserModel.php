<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const ROLE_BUYER = 'buyer';
    public const ROLE_ADMIN = 'admin';

    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'google_id',
        'name',
        'email',
        'avatar_url',
        'role',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'google_id'  => 'required|max_length[64]',
        'name'       => 'required|max_length[120]',
        'email'      => 'required|valid_email|max_length[191]',
        'avatar_url' => 'permit_empty|max_length[500]',
        'role'       => 'in_list[buyer,admin]',
    ];

    public function findByGoogleId(string $googleId): ?array
    {
        return $this->where('google_id', $googleId)->first();
    }

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }
}
