<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BuildingModel extends Model
{
    protected $table            = 'buildings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'name',
        'address',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'code'      => 'required|min_length[2]|max_length[30]',
        'name'      => 'required|min_length[2]|max_length[120]',
        'address'   => 'permit_empty|max_length[255]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ];
}
