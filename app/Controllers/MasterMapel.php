<?php

namespace App\Controllers;

use App\Models\MataPelajaranModel;

class MasterMapel extends BaseController
{
    protected $mapelModel;

    public function __construct()
    {
        $this->mapelModel = new MataPelajaranModel();
    }

    public function index()
    {
        $data = ['title' => 'Mata Pelajaran', 'mapel' => $this->mapelModel->findAll()];
        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['mapel']]);
        }
        return view('master_mapel_list', $data);
    }

    public function create()
    {
        $rules = ['nama_mapel' => 'required', 'kode_mapel' => 'required|is_unique[mata_pelajaran.kode_mapel]'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal. Kode mapel mungkin sudah ada.');
        }

        $this->mapelModel->insert([
            'nama_mapel' => $this->request->getPost('nama_mapel'),
            'kode_mapel' => strtoupper(trim($this->request->getPost('kode_mapel')))
        ]);

        return redirect()->to(base_url('master/mapel'))->with('message', 'Mata Pelajaran berhasil ditambahkan.');
    }

    public function update($id)
    {
        $rules = ['nama_mapel' => 'required', 'kode_mapel' => 'required'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $this->mapelModel->update($id, [
            'nama_mapel' => $this->request->getPost('nama_mapel'),
            'kode_mapel' => strtoupper(trim($this->request->getPost('kode_mapel')))
        ]);

        return redirect()->to(base_url('master/mapel'))->with('message', 'Mata Pelajaran diperbarui.');
    }

    public function delete($id)
    {
        $this->mapelModel->delete($id);
        return redirect()->to(base_url('master/mapel'))->with('message', 'Mata Pelajaran dihapus.');
    }
}
