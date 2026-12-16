<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table            = 'check_ins';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'e_ticket_id',
        'admin_id',
        'checkin_time',
        'status',
    ];

    protected $useTimestamps = true;
}
