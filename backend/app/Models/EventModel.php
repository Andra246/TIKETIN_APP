<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table            = 'events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'category_id',
        'event_name',
        'slug',
        'artist_name',
        'description',
        'poster',
        'event_date',
        'start_time',
        'end_time',
        'venue',
        'address',
        'status',
    ];

    protected $useTimestamps = true;
}
