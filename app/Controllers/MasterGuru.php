<?php

namespace App\Controllers;

use App\Models\GuruModel;
use App\Models\MataPelajaranModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MasterGuru extends BaseController
{
    protected $guruModel;
    protected $mapelModel;
    protected $session;

    public function __construct()
    {
        helper('form');
        $this->guruModel = new GuruModel();
        $this->mapelModel = new MataPelajaranModel();
        $this->session = session();
    }

    public function index()
    {
        $mapelId = $this->request->getGet('mapel');

        $builder = $this->guruModel->where('guru.deleted_at IS NULL');

        if (!empty($mapelId)) {
            $builder->select('guru.*');
            $builder->join('jadwal_guru', 'jadwal_guru.id_guru = guru.id', 'left');
            $builder->where('jadwal_guru.id_mapel', $mapelId);
            $builder->where('jadwal_guru.status_jadwal', 'Aktif');
            $builder->groupBy('guru.id');
        }

        $data = [
            'title' => 'Data Guru & Pengajar',
            'guru' => $builder->findAll(),
            'mataPelajaran' => $this->mapelModel->findAll(),
            'selectedMapel' => $mapelId,
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['guru']]);
        }

        return view('master_guru_list', $data);
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'NIP');
        $sheet->setCellValue('B1', 'NAMA LENGKAP & GELAR');
        $sheet->setCellValue('C1', 'JENIS KELAMIN (L/P)');
        $sheet->setCellValue('A2', '198501012011011001');
        $sheet->setCellValue('B2', 'Ahmad Fauzi, S.Pd.I');
        $sheet->setCellValue('C2', 'L');

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template_import_guru.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }

    public function import()
    {
        $file = $this->request->getFile('file_excel');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel yang valid.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
            unset($rows[1]);

            $errors = [];
            $batchData = [];
            $db = \Config\Database::connect();

            foreach ($rows as $index => $row) {
                $nip = trim($row['A'] ?? '');
                $nama = trim($row['B'] ?? '');
                $jenisKelamin = strtoupper(trim($row['C'] ?? ''));

                if (empty($nip) && empty($nama)) {
                    continue;
                }

                if (empty($nip) || empty($nama) || empty($jenisKelamin)) {
                    $errors[] = "Baris $index: Kolom NIP, Nama, atau Jenis Kelamin tidak boleh kosong.";
                    continue;
                }

                if ($this->guruModel->isNipTaken($nip)) {
                    $errors[] = "Baris $index: NIP $nip sudah terdaftar di database (guru atau pegawai).";
                    continue;
                }

                $batchData[] = [
                    'nip' => $nip,
                    'nama' => $nama,
                    'jenis_kelamin' => $jenisKelamin,
                ];
            }

            if (!empty($errors)) {
                return redirect()->back()->with('error', 'Import dibatalkan karena ditemukan kesalahan (Stop-on-Error):<br>' . implode('<br>', $errors));
            }

            if (!empty($batchData)) {
                foreach ($batchData as $dataGuru) {
                    $guruId = $this->guruModel->insert($dataGuru);
                    if ($guruId) {
                        $db->table('users')->insert([
                            'username' => $dataGuru['nip'],
                            'password' => password_hash($dataGuru['nip'], PASSWORD_DEFAULT),
                            'role' => 'guru',
                            'id_guru' => $guruId,
                            'status_aktif' => 1
                        ]);
                    }
                }
            }

            return redirect()->to(base_url('master/guru'))->with('message', 'Data guru berhasil diimport.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $rules = [
            'nip' => 'required',
            'nama' => 'required',
            'jenis_kelamin' => 'required|in_list[L,P]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal, periksa inputan wajib.');
        }

        $nip = trim($this->request->getPost('nip'));

        if ($this->guruModel->isNipTaken($nip)) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah terdaftar di database (guru atau pegawai).');
        }

        $guruId = $this->guruModel->insert([
            'nip' => $nip,
            'nama' => $this->request->getPost('nama'),
            'jenis_kelamin' => $this->request->getPost('jenis_kelamin'),
            'tempat_lahir' => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'alamat' => $this->request->getPost('alamat'),
            'no_telepon' => $this->request->getPost('no_telepon'),
            'email' => $this->request->getPost('email'),
            'status_kepegawaian' => $this->request->getPost('status_kepegawaian'),
        ]);

        if ($guruId) {
            $db = \Config\Database::connect();
            $db->table('users')->insert([
                'username' => $nip,
                'password' => password_hash($nip, PASSWORD_DEFAULT),
                'role' => 'guru',
                'id_guru' => $guruId,
                'status_aktif' => 1
            ]);
        }

        return redirect()->to(base_url('master/guru'))->with('message', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Update data guru + upload foto dengan auto-compress & resize 3:4
     */
    public function update($id)
    {
        $role = $this->session->get('role');
        $userGuruId = $this->session->get('id_guru');

        if (!in_array($role, ['admin', 'operator']) && $userGuruId != $id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengubah data guru ini.');
        }

        $rules = [
            'nip' => 'required',
            'nama' => 'required',
            'jenis_kelamin' => 'required|in_list[L,P]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $nip = trim($this->request->getPost('nip'));

        if ($this->guruModel->isNipTaken($nip, $id)) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah terdaftar pada guru/pegawai lain.');
        }

        $updateData = [
            'nip' => $nip,
            'nama' => $this->request->getPost('nama'),
            'jenis_kelamin' => $this->request->getPost('jenis_kelamin'),
            'tempat_lahir' => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'alamat' => $this->request->getPost('alamat'),
            'no_telepon' => $this->request->getPost('no_telepon'),
            'email' => $this->request->getPost('email'),
            'status_kepegawaian' => $this->request->getPost('status_kepegawaian'),
        ];

        // Upload & kompresi foto
        $foto = $this->request->getFile('foto');
        if ($foto && $foto->isValid() && !$foto->hasMoved()) {
            $uploadService = new \App\Services\UploadService();
            $result = $uploadService->compressAndResize(
                $foto,
                FCPATH . 'uploads/foto_guru/',
                'guru',
                $id,
                300,
                400,
                75
            );

            if (!$result['status']) {
                return redirect()->back()->withInput()->with('error', $result['error']);
            }

            $updateData['foto'] = $result['path'];
        }

        $this->guruModel->update($id, $updateData);

        $db = \Config\Database::connect();
        $db->table('users')->where('id_guru', $id)->update(['username' => $nip]);

        return redirect()->to(base_url('master/guru'))->with('message', 'Data guru berhasil diperbarui.');
    }

    public function export()
    {
        $mapelId = $this->request->getGet('mapel');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'LAPORAN DATA GURU MTsN 4 JOMBANG');
        $sheet->mergeCells('A1:I1');

        $sheet->setCellValue('A3', 'No');
        $sheet->setCellValue('B3', 'NIP');
        $sheet->setCellValue('C3', 'Nama Lengkap & Gelar');
        $sheet->setCellValue('D3', 'JK');
        $sheet->setCellValue('E3', 'Tempat/Tgl Lahir');
        $sheet->setCellValue('F3', 'No Telepon');
        $sheet->setCellValue('G3', 'Email');
        $sheet->setCellValue('H3', 'Status Kepegawaian');
        $sheet->setCellValue('I3', 'Alamat');

        $builder = $this->guruModel->where('guru.deleted_at IS NULL');
        if (!empty($mapelId)) {
            $builder->select('guru.*');
            $builder->join('jadwal_guru', 'jadwal_guru.id_guru = guru.id', 'left');
            $builder->where('jadwal_guru.id_mapel', $mapelId);
            $builder->where('jadwal_guru.status_jadwal', 'Aktif');
            $builder->groupBy('guru.id');
        }
        $guruList = $builder->findAll();

        $rowNum = 4;
        foreach ($guruList as $key => $g) {
            $sheet->setCellValue('A' . $rowNum, $key + 1);
            $sheet->setCellValue('B' . $rowNum, $g['nip']);
            $sheet->setCellValue('C' . $rowNum, $g['nama']);
            $sheet->setCellValue('D' . $rowNum, $g['jenis_kelamin']);
            $sheet->setCellValue('E' . $rowNum, ($g['tempat_lahir'] ?? '-') . ', ' . ($g['tanggal_lahir'] ?? '-'));
            $sheet->setCellValue('F' . $rowNum, $g['no_telepon'] ?? '-');
            $sheet->setCellValue('G' . $rowNum, $g['email'] ?? '-');
            $sheet->setCellValue('H' . $rowNum, $g['status_kepegawaian'] ?? '-');
            $sheet->setCellValue('I' . $rowNum, $g['alamat'] ?? '-');
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan_data_guru_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }

    public function delete($id)
    {
        $this->guruModel->delete($id);
        return redirect()->to(base_url('master/guru'))->with('message', 'Data guru berhasil dihapus (soft delete).');
    }
}
