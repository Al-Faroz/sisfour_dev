<?php

namespace App\Controllers;

use App\Models\KelasModel;

class MasterKelas extends BaseController
{
    protected $kelasModel;

    public function __construct()
    {
        $this->kelasModel = new KelasModel();
    }

    public function index()
    {
        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        $tahunId = $tahunAktif['id'] ?? null;

        $data = [
            'title' => 'Data Kelas & Rombel',
            'tahunAktif' => $tahunAktif,
            'kelas' => $this->kelasModel->getKelasWithTahun($tahunId)
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['kelas']]);
        }

        return view('master_kelas_list', $data);
    }

    public function create()
    {
        $rules = [
            'tingkat' => 'required|in_list[7,8,9]',
            'rombel' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal, pilih tingkat dan isi rombel.');
        }

        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();

        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran yang berstatus aktif.');
        }

        $tingkat = $this->request->getPost('tingkat');
        $rombel = strtoupper(trim($this->request->getPost('rombel')));

        // Auto-generate nama_kelas: {tingkat}-{rombel} (contoh: 7-A)[cite: 6]
        $namaKelas = $tingkat . '-' . $rombel;

        // Cek duplikat tingkat & rombel di tahun ajaran yang sama
        $exists = $this->kelasModel->where([
            'tingkat' => $tingkat,
            'rombel' => $rombel,
            'id_tahun' => $tahunAktif['id']
        ])->first();

        if ($exists) {
            return redirect()->back()->withInput()->with('error', "Kelas $namaKelas sudah terdaftar pada tahun ajaran ini.");
        }

        $this->kelasModel->insert([
            'tingkat' => $tingkat,
            'rombel' => $rombel,
            'nama_kelas' => $namaKelas,
            'id_tahun' => $tahunAktif['id']
        ]);

        return redirect()->to(base_url('master/kelas'))->with('message', "Kelas $namaKelas berhasil ditambahkan.");
    }

    public function update($id)
    {
        $rules = [
            'tingkat' => 'required|in_list[7,8,9]',
            'rombel' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $tingkat = $this->request->getPost('tingkat');
        $rombel = strtoupper(trim($this->request->getPost('rombel')));
        $namaKelas = $tingkat . '-' . $rombel;

        $kelasCurrent = $this->kelasModel->find($id);
        if (!$kelasCurrent) {
            return redirect()->back()->with('error', 'Data kelas tidak ditemukan.');
        }

        // Cek duplikat dengan mengabaikan ID sendiri
        $exists = $this->kelasModel->where([
            'tingkat' => $tingkat,
            'rombel' => $rombel,
            'id_tahun' => $kelasCurrent['id_tahun'],
            'id != ' => $id
        ])->first();

        if ($exists) {
            return redirect()->back()->withInput()->with('error', "Kelas $namaKelas sudah ada.");
        }

        $this->kelasModel->update($id, [
            'tingkat' => $tingkat,
            'rombel' => $rombel,
            'nama_kelas' => $namaKelas
        ]);

        return redirect()->to(base_url('master/kelas'))->with('message', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Proses Kenaikan Kelas (Tingkat 7 & 8)
     */
    public function naik($id)
    {
        $kelasAsalId = $id;
        $kelasTujuanId = $this->request->getPost('kelas_tujuan_id');

        if (empty($kelasTujuanId)) {
            return redirect()->back()->with('error', 'Pilih kelas tujuan kenaikan terlebih dahulu.');
        }

        if ($kelasAsalId == $kelasTujuanId) {
            return redirect()->back()->with('error', 'Kelas asal dan kelas tujuan tidak boleh sama.');
        }

        $db = \Config\Database::connect();

        // Ambil seluruh anggota siswa di kelas asal
        $anggotaList = $db->table('anggota_kelas')->where('id_kelas', $kelasAsalId)->get()->getResultArray();

        if (empty($anggotaList)) {
            return redirect()->back()->with('error', 'Tidak ada siswa di kelas asal tersebut.');
        }

        $kelasTujuan = $this->kelasModel->find($kelasTujuanId);
        if (!$kelasTujuan) {
            return redirect()->back()->with('error', 'Kelas tujuan tidak ditemukan.');
        }

        // Pindahkan seluruh siswa ke kelas tujuan & tahun ajaran baru kelas tujuan[cite: 6]
        foreach ($anggotaList as $anggota) {
            $db->table('anggota_kelas')->where('id', $anggota['id'])->update([
                'id_kelas' => $kelasTujuanId,
                'id_tahun' => $kelasTujuan['id_tahun']
            ]);
        }

        return redirect()->to(base_url('master/kelas'))->with('message', 'Proses kenaikan kelas berhasil dijalankan untuk seluruh siswa.');
    }

    /**
     * Proses Kelulusan Kelas 9
     */
    public function lulus($id)
    {
        $db = \Config\Database::connect();

        // Ambil seluruh siswa di kelas 9 tersebut
        $anggotaList = $db->table('anggota_kelas')->where('id_kelas', $id)->get()->getResultArray();

        if (empty($anggotaList)) {
            return redirect()->back()->with('error', 'Tidak ada siswa di kelas tersebut.');
        }

        foreach ($anggotaList as $anggota) {
            // Ubah status aktif siswa menjadi 'Lulus'[cite: 6]
            $db->table('siswa')->where('id', $anggota['id_siswa'])->update([
                'status_aktif' => 'Lulus'
            ]);

            // Nonaktifkan kartu pelajar siswa[cite: 6]
            $db->table('kartu_pelajar')->where('id_siswa', $anggota['id_siswa'])->update([
                'status_aktif' => 'Nonaktif'
            ]);
        }

        return redirect()->to(base_url('master/kelas'))->with('message', 'Proses kelulusan kelas berhasil dijalankan. Status siswa diubah menjadi Lulus.');
    }

    public function delete($id)
    {
        $this->kelasModel->delete($id);
        return redirect()->to(base_url('master/kelas'))->with('message', 'Data kelas berhasil dihapus.');
    }
}
