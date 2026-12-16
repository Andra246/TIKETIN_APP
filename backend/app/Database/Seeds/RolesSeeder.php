<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            [
                'role_name' => 'Admin',
                'description' => 'Administrator yang mengelola seluruh sistem TicketIn.',
            ],
            [
                'role_name' => 'Customer',
                'description' => 'Pengguna yang dapat mencari event dan melakukan pemesanan tiket.',
            ],
        ];

        foreach ($roles as $role) {
            $exists = $this->db
                ->table('roles')
                ->where('role_name', $role['role_name'])
                ->countAllResults();

            if ($exists == 0) {
                $this->db->table('roles')->insert($role);
            }
        }
    }
}
