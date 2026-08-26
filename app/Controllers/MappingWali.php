<?php

namespace App\Controllers;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\MappingWaliKelasModel;
use App\Models\TahunAjaranModel;

class MappingWali extends BaseController
{
    protected ?MappingWaliKelasModel $waliModel = null;
    protected ?GuruModel $guruModel = null;
    protected ?KelasModel $kelasModel = null;
    protected ?TahunAjaranModel $tahunAjaranModel = null;
    protected $db;

    public function __construct()
    {
        $this->waliModel = new MappingWaliKelasModel();
        $this->guruModel = new GuruModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->db = \Config\Database::connect();
    }

    /**
     * Tampilkan halaman mapping wali kelas (HTML) atau JSON
     */
    public function index()
    {
        // Ambil tahun ajaran yang sedang aktif
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        $idTahun = $tahunAktif ? $tahunAktif['id'] : 0;

        // Ambil data mapping wali kelas yang ada pada tahun aktif
        $mappingList = $this->db->table('mapping_wali_kelas mw')
            ->select('mw.id, g.nama as nama_guru, k.nama_kelas, t.nama_tahun')
            ->join('guru g', 'g.id = mw.id_guru')
            ->join('kelas k', 'k.id = mw.id_kelas')
            ->join('tahun_ajaran t', 't.id = mw.id_tahun')
            ->where('mw.id_tahun', $idTahun)
            ->where('mw.deleted_at IS NULL')
            ->get()
            ->getResultArray();

        // Ambil guru yang BELUM menjadi wali kelas di tahun aktif (Dropdown exclude)
        $guruTerpakai = $this->db->table('mapping_wali_kelas')
            ->select('id_guru')
            ->where('id_tahun', $idTahun)
            ->where('deleted_at IS NULL')
            ->get()
            ->getResultArray();

        $idsGuruTerpakai = !empty($guruTerpakai) ? array_column($guruTerpakai, 'id_guru') : [];

        $guruBuilder = $this->guruModel->where('deleted_at IS NULL');
        if (!empty($idsGuruTerpakai)) {
            $guruBuilder->whereNotIn('id', $idsGuruTerpakai);
        }
        $guruTersedia = $guruBuilder->findAll();

        // Ambil kelas yang BELUM punya wali di tahun aktif (Dropdown exclude)
        $kelasTerpakai = $this->db->table('mapping_wali_kelas')
            ->select('id_kelas')
            ->where('id_tahun', $idTahun)
            ->where('deleted_at IS NULL')
            ->get()
            ->getResultArray();

        $idsKelasTerpakai = !empty($kelasTerpakai) ? array_column($kelasTerpakai, 'id_kelas') : [];

        $kelasBuilder = $this->kelasModel->where('deleted_at IS NULL')->where('id_tahun', $idTahun);
        if (!empty($idsKelasTerpakai)) {
            $kelasBuilder->whereNotIn('id', $idsKelasTerpakai);
        }
        $kelasTersedia = $kelasBuilder->findAll();

        $data = [
            'title' => 'Mapping Wali Kelas',
            'mappingList' => $mappingList,
            'guruTersedia' => $guruTersedia,
            'kelasTersedia' => $kelasTersedia,
            'tahunAktif' => $tahunAktif
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data]);
        }

        return view('mapping_wali_list', $data);
    }

    /**
     * Proses Assign Wali Kelas dengan Validasi Unique Constraint
     */
    public function assign()
    {
        $rules = [
            'id_guru' => 'required|numeric',
            'id_kelas' => 'required|numeric'
        ];

        if (!$this->validate($rules)) {
            if ($this->request->getGet('format') === 'json') {
                return $this->response->setJSON(['status' => 'error', 'errors' => $this->validator->getErrors()], 400);
            }
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran yang sedang aktif.');
        }

        $idGuru = $this->request->getPost('id_guru');
        $idKelas = $this->request->getPost('id_kelas');
        $idTahun = $tahunAktif['id'];

        // Validasi: 1 guru = maksimal 1 kelas per tahun ajaran
        $cekGuru = $this->waliModel->where(['id_guru' => $idGuru, 'id_tahun' => $idTahun])->first();
        if ($cekGuru) {
            return redirect()->back()->with('error', 'Guru tersebut sudah menjadi wali di kelas lain.');
        }

        // Validasi: 1 kelas = maksimal 1 wali aktif per tahun ajaran
        $cekKelas = $this->waliModel->where(['id_kelas' => $idKelas, 'id_tahun' => $idTahun])->first();
        if ($cekKelas) {
            return redirect()->back()->with('error', 'Kelas tersebut sudah memiliki wali kelas.');
        }

        // Simpan mapping wali kelas
        $this->waliModel->insert([
            'id_guru' => $idGuru,
            'id_kelas' => $idKelas,
            'id_tahun' => $idTahun
        ]);

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Wali kelas berhasil di-assign']);
        }

        return redirect()->to(base_url('master/wali'))->with('message', 'Wali kelas berhasil di-assign');
    }

    /**
     * Hapus / Soft Delete Mapping Wali Kelas
     */
    public function delete($id = null)
    {
        if (!$id) {
            return redirect()->to(base_url('master/wali'))->with('error', 'ID tidak valid');
        }

        $this->waliModel->delete($id);

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Mapping wali kelas berhasil dihapus']);
        }

        return redirect()->to(base_url('master/wali'))->with('message', 'Mapping wali kelas berhasil dihapus');
    }
}
