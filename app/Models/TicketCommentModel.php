<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketCommentModel extends Model
{
    protected $table            = 'ticket_comments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'user_id',
        'body',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'ticket_id' => 'required|integer',
        'user_id'   => 'required|integer',
        'body'      => 'required|min_length[1]',
    ];
}
