<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $email = env('TICKETIN_ADMIN_EMAIL');
        $password = env('TICKETIN_ADMIN_PASSWORD');
        $phone = env('TICKETIN_ADMIN_PHONE', '');

        if (empty($email) || empty($password)) {
            throw new \RuntimeException(
                'TICKETIN_ADMIN_EMAIL dan TICKETIN_ADMIN_PASSWORD harus diatur di file .env'
            );
        }

        $exists = $this->db
            ->table('users')
            ->where('email', $email)
            ->countAllResults();

        if ($exists > 0) {
            echo "Akun Admin sudah tersedia.\n";
            return;
        }

        $adminRole = $this->db
            ->table('roles')
            ->where('role_name', 'Admin')
            ->get()
            ->getRowArray();

        if (!$adminRole) {
            echo "Role Admin belum tersedia.\n";
            return;
        }

        $this->db->table('users')->insert([
            'role_id' => $adminRole['id'],
            'name' => 'Administrator',
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => $phone,
            'status' => 'active',
        ]);

        echo "Admin berhasil dibuat.\n";
    }
}
