<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'employee_no',
        'name',
        'email',
        'password_hash',
        'role_id',
        'department_id',
        'homebase_building_id',
        'is_active',
        'last_login_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'name'          => 'required|min_length[2]|max_length[150]',
        'email'         => 'required|valid_email|max_length[160]',
        'password_hash' => 'required|min_length[8]|max_length[255]',
        'role_id'       => 'required|integer',
        'is_active'     => 'permit_empty|in_list[0,1]',
    ];
}
