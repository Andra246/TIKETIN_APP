<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'booking_id',
        'payment_method',
        'payment_reference',
        'amount',
        'status',
        'paid_at',
    ];

    protected $useTimestamps = true;
}
