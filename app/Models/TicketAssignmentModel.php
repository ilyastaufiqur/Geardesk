<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketAssignmentModel extends Model
{
    protected $table            = 'ticket_assignments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'technician_id',
        'assigned_by',
        'action_type',
        'reason',
        'is_active',
        'assigned_at',
        'ended_at',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'ticket_id'     => 'required|integer',
        'technician_id' => 'required|integer',
        'action_type'   => 'required|max_length[30]',
        'is_active'     => 'permit_empty|in_list[0,1]',
        'assigned_at'   => 'required',
    ];
}
