<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketSlaTrackingModel extends Model
{
    protected $table            = 'ticket_sla_tracking';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'policy_id',
        'policy_snapshot',
        'response_target_minutes',
        'response_elapsed_minutes',
        'response_remaining_mins',
        'response_deadline_at',
        'response_met_at',
        'response_status',
        'resolution_target_minutes',
        'resolution_target_mins',
        'resolution_elapsed_minutes',
        'resolution_elapsed_mins',
        'resolution_remaining_mins',
        'resolution_deadline_at',
        'resolution_met_at',
        'resolution_status',
        'at_risk_threshold_pct',
        'paused_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'ticket_id'               => 'required|integer',
        'response_target_minutes' => 'required|integer',
        'at_risk_threshold_pct'   => 'required|integer',
    ];
}
