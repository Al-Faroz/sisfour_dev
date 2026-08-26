<?php

namespace App\Controllers;

use App\Services\MenuService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class BaseController extends Controller
{
    protected $helpers = [];
    protected $menuService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        // 🔥 PASTIKAN ROLE SESUAI DATABASE (PERMANEN)
        $this->syncRole();

        // 🔥 LOAD MENU SETELAH ROLE BENAR
        $this->menuService = new MenuService();
        $session = session();

        if ($session->get('is_logged_in')) {
            $roleUser = $session->get('role');
            $menuTree = $this->menuService->getMenuTree($roleUser);
            service('renderer')->setVar('menuTree', $menuTree);
        }
    }

    private function syncRole()
    {
        $session = session();

        if (!$session->get('is_logged_in')) {
            return;
        }

        $idUser = $session->get('id_user');
        if (!$idUser) {
            return;
        }

        $db = \Config\Database::connect();
        $user = $db->table('users')
            ->select('role, id_guru, id_pegawai, id_siswa, status_aktif')
            ->where('id', $idUser)
            ->get()
            ->getRowArray();

        if (!$user) {
            $session->destroy();
            return;
        }

        // 🔥 UPDATE SESSION JIKA BERBEDA
        if ($session->get('role') !== $user['role']) {
            $session->set('role', $user['role']);
        }
        if ($session->get('id_guru') != $user['id_guru']) {
            $session->set('id_guru', $user['id_guru']);
        }
        if ($session->get('id_pegawai') != $user['id_pegawai']) {
            $session->set('id_pegawai', $user['id_pegawai']);
        }
        if ($session->get('id_siswa') != $user['id_siswa']) {
            $session->set('id_siswa', $user['id_siswa']);
        }

        if ($user['status_aktif'] == 0) {
            $session->destroy();
            redirect()->to('/auth/login')->with('error', 'Akun dinonaktifkan.');
        }
    }
}
