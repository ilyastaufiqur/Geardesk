<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table            = 'activity_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'actor_user_id',
        'action',
        'entity_type',
        'entity_id',
        'before_payload',
        'after_payload',
        'reason',
        'ip_address',
        'user_agent',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'action'      => 'required|min_length[2]|max_length[80]',
        'entity_type' => 'required|min_length[2]|max_length[80]',
    ];
}
