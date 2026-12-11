<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class SlaPolicyModel extends Model
{
    protected $table            = 'sla_policies';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'priority',
        'name',
        'response_target_minutes',
        'resolution_target_minutes',
        'resolution_target_mins',
        'at_risk_threshold_pct',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'priority'                => 'required|in_list[critical,high,medium,low]',
        'response_target_minutes' => 'required|integer',
        'at_risk_threshold_pct'   => 'required|integer',
        'is_active'               => 'permit_empty|in_list[0,1]',
    ];
}
