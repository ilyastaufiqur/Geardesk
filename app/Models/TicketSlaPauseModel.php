<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketSlaPauseModel extends Model
{
    protected $table            = 'ticket_sla_pauses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'metric',
        'paused_at',
        'resumed_at',
        'paused_minutes',
        'reason',
        'created_by',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'ticket_id' => 'required|integer',
        'paused_at' => 'required',
    ];
}
