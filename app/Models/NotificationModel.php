<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'ticket_id',
        'title',
        'message',
        'is_read',
        'read_at',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'user_id' => 'required|integer',
        'title'   => 'required|min_length[2]|max_length[160]',
        'message' => 'required|min_length[2]',
        'is_read' => 'permit_empty|in_list[0,1]',
    ];
}
