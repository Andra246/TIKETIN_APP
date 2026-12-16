<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;

class UserController extends BaseController
{
    private function checkAdmin()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Halaman ini hanya untuk Admin.');
        }

        return null;
    }

    // ==========================================
    // DAFTAR CUSTOMER
    // ==========================================
    public function index()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();

        $keyword = trim((string) $this->request->getGet('keyword'));

        $builder = $db->table('users')
            ->select('id, name, email, phone, status, created_at')
            ->where('role_id', 2);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('email', $keyword)
                ->groupEnd();
        }

        $users = $builder
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/users/index', [
            'users' => $users,
            'keyword' => $keyword
        ]);
    }

    // ==========================================
    // FORM EDIT CUSTOMER
    // ==========================================
    public function edit($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $userModel = new UserModel();

        $user = $userModel
            ->where('id', $id)
            ->where('role_id', 2)
            ->first();

        if (!$user) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Customer tidak ditemukan.');
        }

        return view('admin/users/edit', [
            'user' => $user
        ]);
    }

    // ==========================================
    // UPDATE DATA CUSTOMER
    // ==========================================
    public function update($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $userModel = new UserModel();

        $user = $userModel
            ->where('id', $id)
            ->where('role_id', 2)
            ->first();

        if (!$user) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Customer tidak ditemukan.');
        }

        $name = trim((string) $this->request->getPost('name'));
        $email = trim((string) $this->request->getPost('email'));
        $phone = trim((string) $this->request->getPost('phone'));

        if ($name === '' || strlen($name) > 100) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama wajib diisi dan maksimal 100 karakter.');
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format email tidak valid.');
        }

        if (strlen($phone) > 20) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nomor telepon maksimal 20 karakter.');
        }

        // Periksa apakah email sudah digunakan akun lain
        $existingEmail = $userModel
            ->where('email', $email)
            ->where('id !=', $id)
            ->first();

        if ($existingEmail) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email sudah digunakan akun lain.');
        }

        $userModel->update($id, [
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null
        ]);

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Data Customer berhasil diperbarui.');
    }

    // ==========================================
    // AKTIFKAN / NONAKTIFKAN CUSTOMER
    // ==========================================
    public function toggleStatus($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $userModel = new UserModel();

        $user = $userModel
            ->where('id', $id)
            ->where('role_id', 2)
            ->first();

        if (!$user) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Customer tidak ditemukan.');
        }

        $newStatus = $user['status'] === 'active'
            ? 'inactive'
            : 'active';

        $userModel->update($id, [
            'status' => $newStatus
        ]);

        return redirect()->to(site_url('admin/users'))
            ->with(
                'success',
                'Status akun berhasil diubah menjadi ' . $newStatus . '.'
            );
    }

    // ==========================================
    // HAPUS CUSTOMER
    // ==========================================
    public function delete($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $userModel = new UserModel();

        $user = $userModel
            ->where('id', $id)
            ->where('role_id', 2)
            ->first();

        if (!$user) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Customer tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        // Jangan hapus Customer yang memiliki riwayat booking
        $hasBooking = $db->table('bookings')
            ->where('user_id', $id)
            ->countAllResults();

        if ($hasBooking > 0) {
            return redirect()->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Customer tidak dapat dihapus karena memiliki riwayat booking.'
                );
        }

        $userModel->delete($id);

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Akun Customer berhasil dihapus.');
    }
}
