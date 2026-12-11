<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BusinessHolidayModel extends Model
{
    protected $table            = 'business_holidays';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'scope',
        'holiday_date',
        'name',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'holiday_date' => 'required|valid_date',
        'name'         => 'required|min_length[2]|max_length[150]',
    ];
}
