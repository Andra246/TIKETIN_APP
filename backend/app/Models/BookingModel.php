<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table            = 'bookings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'booking_code',
        'user_id',
        'event_id',
        'booking_date',
        'subtotal',
        'admin_fee',
        'discount',
        'total_amount',
        'status',
        'expired_at',
    ];

    protected $useTimestamps = true;
}
