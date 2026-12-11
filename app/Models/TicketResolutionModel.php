<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketResolutionModel extends Model
{
    protected $table            = 'ticket_resolutions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'episode_number',
        'diagnosis',
        'action_taken',
        'solution',
        'resolved_by',
        'resolved_at',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'ticket_id'      => 'required|integer',
        'episode_number' => 'required|integer',
        'diagnosis'      => 'required|min_length[2]',
        'action_taken'   => 'required|min_length[2]',
        'solution'       => 'required|min_length[2]',
        'resolved_by'    => 'required|integer',
        'resolved_at'    => 'required',
    ];
}
