<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class AssetModel extends Model
{
    protected $table            = 'assets';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'asset_code',
        'name',
        'category_id',
        'brand',
        'model',
        'serial_number',
        'purchase_date',
        'warranty_expiry_date',
        'condition',
        'status',
        'room_id',
        'department_id',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'asset_code'  => 'required|min_length[2]|max_length[60]',
        'name'        => 'required|min_length[2]|max_length[160]',
        'category_id' => 'required|integer',
        'condition'   => 'required|in_list[good,fair,poor,damaged]',
        'status'      => 'required|in_list[active,maintenance,inactive,disposed]',
    ];
}
