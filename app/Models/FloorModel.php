<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class FloorModel extends Model
{
    protected $table            = 'floors';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'building_id',
        'name',
        'level_order',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'building_id' => 'required|integer',
        'name'        => 'required|min_length[1]|max_length[100]',
        'level_order' => 'required|integer',
        'is_active'   => 'permit_empty|in_list[0,1]',
    ];
}
