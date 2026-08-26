<?php

namespace App\Controllers;

use App\Models\SiswaModel;

class ProfileSiswa extends BaseController
{
    protected $siswaModel;

    public function __construct()
    {
        $this->siswaModel = new SiswaModel();
    }

    public function index()
    {
        $idSiswa = session()->get('id_siswa');
        if (!$idSiswa) {
            return redirect()->to('/dashboard')->with('error', 'Anda bukan siswa.');
        }

        $siswa = $this->siswaModel
            ->select('siswa.*, kelas.nama_kelas')
            ->join('anggota_kelas', 'anggota_kelas.id_siswa = siswa.id', 'left')
            ->join('kelas', 'kelas.id = anggota_kelas.id_kelas', 'left')
            ->where('siswa.id', $idSiswa)
            ->where('siswa.deleted_at IS NULL')
            ->first();

        if (!$siswa) {
            return redirect()->to('/dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $data = [
            'title' => 'Profile Siswa',
            'siswa' => $siswa
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $siswa]);
        }

        return view('profile_siswa_view', $data);
    }
}
