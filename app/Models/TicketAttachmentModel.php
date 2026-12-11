<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TicketAttachmentModel extends Model
{
    protected $table            = 'ticket_attachments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_id',
        'uploaded_by',
        'original_name',
        'storage_path',
        'stored_name',
        'mime_type',
        'file_size',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [
        'ticket_id'     => 'required|integer',
        'uploaded_by'   => 'required|integer',
        'original_name' => 'required|max_length[255]',
        'mime_type'     => 'required|max_length[80]',
        'file_size'     => 'required|integer',
    ];
}
