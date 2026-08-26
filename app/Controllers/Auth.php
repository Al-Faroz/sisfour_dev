<?php

namespace App\Controllers;

use App\Services\AuthService;

class Auth extends BaseController
{
    protected $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Halaman Login Web[cite: 6]
     */
    public function login()
    {
        // Jika sudah login, lempar langsung ke dashboard[cite: 3]
        if (session()->get('is_logged_in')) {

            return redirect()->to(base_url('dashboard'));

        }

        // Proses Submit Login
        if ($this->request->getMethod() === 'POST' || $this->request->getMethod() === 'post') {

            $username = $this->request->getPost('username');
            $password = $this->request->getPost('password');
            $ipAddress = $this->request->getIPAddress();

            // Panggil Service Login[cite: 6]
            $result = $this->authService->login($username, $password, $ipAddress);

            // Cek jika request adalah JSON (Dual Output)[cite: 6]
            if ($this->request->getGet('format') === 'json') {
                if ($result['status']) {
                    return $this->response->setJSON(['status' => 'success', 'data' => $result]);
                }
                return $this->response->setJSON(['status' => 'error', 'message' => $result['message']])->setStatusCode(401);
            }

            // Output Web HTML
            if ($result['status']) {
                return redirect()->to('/dashboard'); // Redirect ke dashboard sesuai role[cite: 3]
            }
            return redirect()->back()->with('error', $result['message'])->withInput();

        }

        // Tampilkan halaman view login (Nanti akan dibuat di Tahap Mockup UI)
        return view('auth_login');
    }

    /**
     * Logout Web[cite: 6]
     */
    public function logout()
    {
        $this->authService->logout();

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Logout berhasil']);
        }

        return redirect()->to('/auth/login')->with('message', 'Anda berhasil keluar dari sistem.');
    }
}
