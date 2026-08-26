<?php

namespace App\Controllers;

use App\Models\TahunAjaranModel;

class MasterTahunAjaran extends BaseController
{
    protected $tahunAjaranModel;

    public function __construct()
    {
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Tahun Ajaran',
            'tahun_ajaran' => $this->tahunAjaranModel->findAll()
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['tahun_ajaran']]);
        }

        return view('master_tahun_list', $data);
    }

    public function create()
    {
        $rules = ['nama_tahun' => 'required'];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $statusAktif = $this->request->getPost('status_aktif') ? 1 : 0;

        // Jika diset aktif, nonaktifkan tahun ajaran lainnya terlebih dahulu di level Service/DB[cite: 3]
        if ($statusAktif == 1) {
            $this->tahunAjaranModel->where('status_aktif', 1)->set(['status_aktif' => 0])->update();
        }

        $this->tahunAjaranModel->insert([
            'nama_tahun' => $this->request->getPost('nama_tahun'),
            'status_aktif' => $statusAktif
        ]);

        return redirect()->to(base_url('master/tahun'))->with('message', 'Tahun ajaran berhasil ditambahkan');
    }

    /**
     * Method khusus untuk mengaktifkan tahun ajaran tertentu
     */
    public function aktifkan($id)
    {
        // 1. Nonaktifkan semua tahun ajaran[cite: 3]
        $this->tahunAjaranModel->set(['status_aktif' => 0])->update();

        // 2. Aktifkan tahun ajaran yang dipilih[cite: 3]
        $this->tahunAjaranModel->update($id, ['status_aktif' => 1]);

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Tahun ajaran berhasil diaktifkan']);
        }

        return redirect()->to(base_url('master/tahun'))->with('message', 'Tahun ajaran berhasil diaktifkan');
    }
}
