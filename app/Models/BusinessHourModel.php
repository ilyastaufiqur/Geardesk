<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BusinessHourModel extends Model
{
    protected $table            = 'business_hours';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'scope',
        'day_of_week',
        'work_start',
        'work_end',
        'start_time',
        'end_time',
        'break_start',
        'break_end',
        'is_working',
        'timezone',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'day_of_week' => 'required|integer',
        'is_working'  => 'required|in_list[0,1]',
    ];
}
