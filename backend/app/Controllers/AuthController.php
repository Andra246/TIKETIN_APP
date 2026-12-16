<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\RoleModel;

class AuthController extends BaseController
{
    // HALAMAN LOGIN
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            if ((int) session()->get('role_id') === 1) {
                return redirect()->to('/admin/dashboard');
            }

            if ((int) session()->get('role_id') === 2) {
                return redirect()->to('/customer/dashboard');
            }
        }

        return view('auth/login');
    }

    // PROSES LOGIN
    public function loginProcess()
    {
        $email = trim($this->request->getPost('email'));
        $password = $this->request->getPost('password');

        $userModel = new UserModel();

        $user = $userModel
            ->where('email', $email)
            ->first();

        if (!$user || !password_verify($password, $user['password'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email atau password salah.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Akun kamu tidak aktif.');
        }

        session()->regenerate();

        session()->set([
            'user_id'    => $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'role_id'    => $user['role_id'],
            'isLoggedIn' => true,
        ]);

        // Redirect berdasarkan role
        if ((int) $user['role_id'] === 1) {
            return redirect()->to('/admin/dashboard');
        }

        if ((int) $user['role_id'] === 2) {
            return redirect()->to('/customer/dashboard');
        }

        return redirect()->to('/');
    }

    // HALAMAN REGISTRASI
    public function register()
    {
        if (session()->get('isLoggedIn')) {
            if ((int) session()->get('role_id') === 1) {
                return redirect()->to('/admin/dashboard');
            }

            if ((int) session()->get('role_id') === 2) {
                return redirect()->to('/customer/dashboard');
            }
        }

        return view('auth/register');
    }

    // PROSES REGISTRASI
    public function registerProcess()
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone' => 'permit_empty|max_length[20]',
            'password' => 'required|min_length[8]',
            'confirm_password' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $roleModel = new RoleModel();
        $userModel = new UserModel();

        $customerRole = $roleModel
            ->where('role_name', 'Customer')
            ->first();

        if (!$customerRole) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Role Customer belum tersedia.');
        }

        $userModel->insert([
            'role_id' => $customerRole['id'],
            'name' => trim($this->request->getPost('name')),
            'email' => trim($this->request->getPost('email')),
            'password' => password_hash(
                $this->request->getPost('password'),
                PASSWORD_DEFAULT
            ),
            'phone' => trim($this->request->getPost('phone') ?? ''),
            'status' => 'active',
        ]);

        return redirect()->to('/login')
            ->with('success', 'Registrasi berhasil. Silakan login.');
    }

    // LOGOUT
    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login')
            ->with('success', 'Kamu berhasil logout.');
    }
}
