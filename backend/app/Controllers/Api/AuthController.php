<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\RoleModel;
use App\Models\ApiTokenModel;

class AuthController extends BaseController
{
    public function login()
    {
        // Ambil data JSON dari aplikasi mobile
        $data = $this->request->getJSON(true);

        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        // Validasi input
        if (empty($email) || empty($password)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Email dan password wajib diisi.'
            ])->setStatusCode(400);
        }

        $userModel = new UserModel();
        $roleModel = new RoleModel();

        // Cari user berdasarkan email
        $user = $userModel
            ->where('email', $email)
            ->first();

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Email atau password salah.'
            ])->setStatusCode(401);
        }

        // Periksa status akun
        if ($user['status'] !== 'active') {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Akun kamu tidak aktif.'
            ])->setStatusCode(403);
        }

        // Pastikan akun memiliki role Customer
        $customerRole = $roleModel
            ->where('role_name', 'Customer')
            ->first();

        if (!$customerRole || (int) $user['role_id'] !== (int) $customerRole['id']) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Aplikasi mobile hanya dapat digunakan oleh Customer.'
            ])->setStatusCode(403);
        }

        // Buat token autentikasi
        $token = bin2hex(random_bytes(32));

        // Simpan hash token ke database
        $tokenModel = new ApiTokenModel();

        $tokenModel->insert([
            'user_id' => $user['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days'))
        ]);

        // Kirim token dan informasi user ke mobile
        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'role_id' => $user['role_id']
                ]
            ]
        ]);
    }


    public function register()
    {
        $data = $this->request->getJSON(true);

        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        // Validasi input
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[20]',
            'password' => 'required|min_length[8]',
        ];

        if (!$this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data registrasi tidak valid.',
                'errors' => $this->validator->getErrors()
            ])->setStatusCode(400);
        }

        if ($password !== $confirmPassword) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Konfirmasi password tidak cocok.'
            ])->setStatusCode(400);
        }

        $userModel = new UserModel();
        $roleModel = new RoleModel();

        // Periksa email sudah terdaftar atau belum
        if ($userModel->where('email', $email)->first()) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Email sudah terdaftar.'
            ])->setStatusCode(409);
        }

        // Ambil role Customer
        $customerRole = $roleModel
            ->where('role_name', 'Customer')
            ->first();

        if (!$customerRole) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Role Customer belum tersedia.'
            ])->setStatusCode(500);
        }

        // Simpan akun baru
        $userId = $userModel->insert([
            'role_id' => $customerRole['id'],
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active'
        ]);

        if (!$userId) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Registrasi gagal.'
            ])->setStatusCode(500);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Registrasi berhasil. Silakan login.'
        ])->setStatusCode(201);
    }


    public function profile()
    {
        // Ambil ID user dari AuthFilter
        $userId = $this->request->userId ?? null;

        if (!$userId) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Pengguna tidak ditemukan.'
            ])->setStatusCode(401);
        }

        $userModel = new UserModel();

        $user = $userModel
            ->select('id, name, email, phone, role_id, status')
            ->find($userId);

        if (!$user) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data pengguna tidak ditemukan.'
            ])->setStatusCode(404);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Profil berhasil diambil.',
            'data' => [
                'user' => $user
            ]
        ]);
    }


    public function logout()
    {
        $authHeader = $this->request->getHeaderLine('Authorization');
        $token = substr($authHeader, 7);

        $tokenModel = new ApiTokenModel();

        $tokenModel
            ->where('token_hash', hash('sha256', $token))
            ->delete();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Logout berhasil.'
        ]);
    }



}
