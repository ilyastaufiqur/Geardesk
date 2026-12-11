<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketModel extends Model
{
    protected $table            = 'tickets';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_number',
        'requester_id',
        'asset_id',
        'category_id',
        'subject',
        'description',
        'priority',
        'status',
        'current_assignee_id',
        'snapshot_building_id',
        'snapshot_floor_id',
        'snapshot_room_id',
        'location_snapshot_text',
        'reopen_count',
        'first_responded_at',
        'resolved_at',
        'closed_at',
        'confirmation_deadline_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'ticket_number' => 'required|min_length[4]|max_length[40]',
        'requester_id'  => 'required|integer',
        'category_id'   => 'required|integer',
        'subject'       => 'required|min_length[3]|max_length[200]',
        'description'   => 'required|min_length[3]',
        'priority'      => 'required|in_list[critical,high,medium,low]',
        'status'        => 'required|in_list[open,in_progress,pending,resolved,closed]',
    ];
}
