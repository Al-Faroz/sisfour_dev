<?php

namespace App\Services;

class LogActivityService
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function logActivity($idUser, $aksi, $modul, $keterangan)
    {
        $this->db->table('log_activity')->insert([
            'id_user' => $idUser,
            'aksi' => $aksi,
            'modul' => $modul,
            'keterangan' => $keterangan,
            'waktu' => date('Y-m-d H:i:s')
        ]);
    }
}
