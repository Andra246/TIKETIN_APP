<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'role_id',
        'name',
        'email',
        'password',
        'phone',
        'status',
    ];

    protected $useTimestamps = true;
}
