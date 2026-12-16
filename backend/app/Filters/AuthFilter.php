<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\ApiTokenModel;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Ambil token dari header Authorization
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            return service('response')
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Token autentikasi tidak ditemukan.'
                ])
                ->setStatusCode(401);
        }

        // Ambil token asli
        $token = substr($authHeader, 7);

        // Cari token berdasarkan hash
        $tokenModel = new ApiTokenModel();

        $tokenData = $tokenModel
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (!$tokenData) {
            return service('response')
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Token tidak valid.'
                ])
                ->setStatusCode(401);
        }

        // Periksa masa berlaku token
        if (
            !empty($tokenData['expires_at']) &&
            strtotime($tokenData['expires_at']) < time()
        ) {
            $tokenModel->delete($tokenData['id']);

            return service('response')
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Token sudah kedaluwarsa. Silakan login kembali.'
                ])
                ->setStatusCode(401);
        }

        // Simpan ID user agar bisa digunakan controller
        $request->userId = $tokenData['user_id'];
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        // Tidak ada proses setelah request.
    }
}
