<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketReopenHistoryModel extends Model
{
    protected $table            = 'ticket_reopen_histories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'actor_id',
        'reopened_by',
        'reason',
        'reopened_at',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'ticket_id'   => 'required|integer',
        'reason'      => 'required|min_length[2]',
        'reopened_at' => 'required',
    ];
}
