<?php

namespace App\Controllers;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\MappingWaliKelasModel;
use App\Models\TahunAjaranModel;

class MappingWaliKelas extends BaseController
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

    public function index()
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        $idTahun = $tahunAktif ? $tahunAktif['id'] : 0;

        $mappingList = $this->db->table('mapping_wali_kelas mw')
            ->select('mw.id, g.nama as nama_guru, g.nip, k.nama_kelas, t.nama_tahun')
            ->join('guru g', 'g.id = mw.id_guru')
            ->join('kelas k', 'k.id = mw.id_kelas')
            ->join('tahun_ajaran t', 't.id = mw.id_tahun')
            ->where('mw.id_tahun', $idTahun)
            ->where('mw.deleted_at IS NULL')
            ->get()
            ->getResultArray();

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
        $guruAvailable = $guruBuilder->findAll();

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
        $kelasAvailable = $kelasBuilder->findAll();

        $data = [
            'title' => 'Mapping Wali Kelas',
            'tahunAktif' => $tahunAktif,
            'mappingList' => $mappingList,
            'guruAvailable' => $guruAvailable,
            'kelasAvailable' => $kelasAvailable
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data]);
        }

        return view('mapping_wali_list', $data);
    }

    public function assign()
    {
        $rules = [
            'id_guru' => 'required|numeric',
            'id_kelas' => 'required|numeric'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Pilih guru dan kelas terlebih dahulu.');
        }

        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $idGuru = $this->request->getPost('id_guru');
        $idKelas = $this->request->getPost('id_kelas');
        $idTahun = $tahunAktif['id'];

        $cekGuru = $this->waliModel->where(['id_guru' => $idGuru, 'id_tahun' => $idTahun])->first();
        if ($cekGuru) {
            return redirect()->back()->with('error', 'Guru tersebut sudah menjadi wali di kelas lain.');
        }

        $cekKelas = $this->waliModel->where(['id_kelas' => $idKelas, 'id_tahun' => $idTahun])->first();
        if ($cekKelas) {
            $this->waliModel->update($cekKelas['id'], ['id_guru' => $idGuru]);
        } else {
            $this->waliModel->insert([
                'id_guru' => $idGuru,
                'id_kelas' => $idKelas,
                'id_tahun' => $idTahun
            ]);
        }

        return redirect()->to(base_url('master/wali-kelas'))->with('message', 'Wali kelas berhasil di-assign.');
    }

    public function delete($id = null)
    {
        if (!$id) {
            return redirect()->to(base_url('master/wali-kelas'))->with('error', 'ID tidak valid.');
        }

        $this->waliModel->delete($id);

        return redirect()->to(base_url('master/wali-kelas'))->with('message', 'Mapping wali kelas berhasil dihapus.');
    }
}
