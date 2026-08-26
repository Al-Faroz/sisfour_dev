<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Pastikan user sudah login sebelum mengakses endpoint[cite: 6]
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('is_logged_in')) {
            // Jika request meminta JSON (API Dual Output)[cite: 6]
            if ($request->getGet('format') === 'json' || $request->isAJAX()) {
                return \Config\Services::response()->setJSON([
                    'status' => 'error',
                    'code' => 401,
                    'message' => 'Unauthorized. Silakan login terlebih dahulu.'
                ])->setStatusCode(401);
            }

            // Redirect ke halaman login untuk web
            return redirect()->to('/auth/login')->with('error', 'Sesi Anda telah habis. Silakan login kembali.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada logic after yang dibutuhkan saat ini
    }
}
