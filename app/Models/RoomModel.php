<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table            = 'rooms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'floor_id',
        'code',
        'name',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'floor_id'  => 'required|integer',
        'code'      => 'required|min_length[1]|max_length[40]',
        'name'      => 'required|min_length[2]|max_length[120]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ];
}
