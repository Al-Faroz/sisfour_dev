<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {

        $role = session()->get('role');
        $db = \Config\Database::connect();

        $data = ['title' => 'Dashboard'];

        // Ambil nama dari tabel yang sesuai
        $idGuru = session()->get('id_guru');
        $idSiswa = session()->get('id_siswa');
        $namaUser = session()->get('username');

        if ($idGuru) {
            $guru = $db->table('guru')->select('nama')->where('id', $idGuru)->get()->getRowArray();
            if ($guru) {
                $namaUser = $guru['nama'];
            }
        } elseif ($idSiswa) {
            $siswa = $db->table('siswa')->select('nama')->where('id', $idSiswa)->get()->getRowArray();
            if ($siswa) {
                $namaUser = $siswa['nama'];
            }
        }

        $data['nama_user'] = $namaUser;

        // Data spesifik per role
        switch ($role) {
            case 'admin':
            case 'operator':
                $data['totalSiswa'] = $db->table('siswa')->where('status_aktif', 'Aktif')->countAllResults();
                $data['totalGuru'] = $db->table('guru')->where('deleted_at IS NULL')->countAllResults();
                $data['totalKelas'] = $db->table('kelas')->where('deleted_at IS NULL')->countAllResults();
                break;
        }

        // Tentukan view sesuai role

        $viewFile = "dashboard_{$role}";
        if (!is_file(APPPATH . "Views/{$viewFile}.php")) {
            $viewFile = 'dashboard_default';
        }

        return view($viewFile, $data);

    }
}
