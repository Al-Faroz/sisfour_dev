<?php

namespace App\Controllers;

use App\Models\GuruModel;

class ProfileGuru extends BaseController
{
    protected $guruModel;

    public function __construct()
    {
        $this->guruModel = new GuruModel();
    }

    public function index()
    {
        $idGuru = session()->get('id_guru');
        if (!$idGuru) {
            return redirect()->to('/dashboard')->with('error', 'Anda bukan guru.');
        }

        $guru = $this->guruModel->find($idGuru);
        if (!$guru) {
            return redirect()->to('/dashboard')->with('error', 'Data guru tidak ditemukan.');
        }

        $data = [
            'title' => 'Profile Guru',
            'guru' => $guru
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $guru]);
        }

        return view('profile_guru_view', $data);
    }

    public function update()
    {
        $idGuru = session()->get('id_guru');
        if (!$idGuru) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        // Hanya field yang boleh diubah (lihat 09_PROFILE)
        $updateData = [
            'tempat_lahir' => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'alamat' => $this->request->getPost('alamat'),
            'no_telepon' => $this->request->getPost('no_telepon'),
            'email' => $this->request->getPost('email'),
            'status_kepegawaian' => $this->request->getPost('status_kepegawaian'),
        ];

        // Upload foto
        $foto = $this->request->getFile('foto');
        if ($foto && $foto->isValid() && !$foto->hasMoved()) {
            $uploadService = new \App\Services\UploadService();
            $result = $uploadService->compressAndResize(
                $foto,
                FCPATH . 'uploads/foto_guru/',
                'guru',
                $idGuru,
                300,
                400,
                75
            );

            if (!$result['status']) {
                return redirect()->back()->withInput()->with('error', $result['error']);
            }
            $updateData['foto'] = $result['path'];
        }

        $this->guruModel->update($idGuru, $updateData);

        return redirect()->to('/profile/guru')->with('message', 'Profile berhasil diperbarui.');
    }

    public function uploadFoto()
    {
        $idGuru = session()->get('id_guru');
        if (!$idGuru) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $foto = $this->request->getFile('foto');
        if (!$foto || !$foto->isValid()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'File tidak valid.']);
        }

        $uploadService = new \App\Services\UploadService();
        $result = $uploadService->compressAndResize(
            $foto,
            FCPATH . 'uploads/foto_guru/',
            'guru',
            $idGuru,
            300,
            400,
            75
        );

        if (!$result['status']) {
            return $this->response->setJSON(['status' => 'error', 'message' => $result['error']]);
        }

        $this->guruModel->update($idGuru, ['foto' => $result['path']]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Foto berhasil diupload',
            'data' => [
                'foto' => $result['path'],
                'foto_url' => base_url($result['path'])
            ]
        ]);
    }
}
