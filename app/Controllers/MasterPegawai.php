<?php

namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MasterPegawai extends BaseController
{
    protected $pegawaiModel;

    public function __construct()
    {
        $this->pegawaiModel = new \App\Models\PegawaiModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Data Pegawai',
            'pegawai' => $this->pegawaiModel->where('deleted_at IS NULL')->findAll()
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['pegawai']]);
        }

        return view('master_pegawai_list', $data);
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'NIP');
        $sheet->setCellValue('B1', 'NAMA LENGKAP');
        $sheet->setCellValue('C1', 'JABATAN');

        $sheet->setCellValue('A2', '198501012011011002');
        $sheet->setCellValue('B2', 'Budi Santoso');
        $sheet->setCellValue('C2', 'Staff TU');

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template_import_pegawai.xlsx"');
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
                $jabatan = trim($row['C'] ?? '');

                if (empty($nip) && empty($nama)) {
                    continue;
                }

                if (empty($nip) || empty($nama) || empty($jabatan)) {
                    $errors[] = "Baris $index: NIP, Nama, atau Jabatan tidak boleh kosong.";
                    continue;
                }

                // Cek NIP (Guru + Pegawai)
                if ($this->isNipTaken($nip)) {
                    $errors[] = "Baris $index: NIP $nip sudah terdaftar di database (guru atau pegawai).";
                    continue;
                }

                $batchData[] = ['nip' => $nip, 'nama' => $nama, 'jabatan' => $jabatan];
            }

            if (!empty($errors)) {
                return redirect()->back()->with('error', 'Import dibatalkan (Stop-on-Error):<br>' . implode('<br>', $errors));
            }

            foreach ($batchData as $data) {
                $id = $this->pegawaiModel->insert($data);
                if ($id) {
                    $db->table('users')->insert([
                        'username' => $data['nip'],
                        'password' => password_hash($data['nip'], PASSWORD_DEFAULT),
                        'role' => 'operator', // default operator
                        'id_pegawai' => $id,
                        'status_aktif' => 1
                    ]);
                }
            }

            return redirect()->to(base_url('master/pegawai'))->with('message', 'Data pegawai berhasil diimport.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $rules = ['nip' => 'required', 'nama' => 'required', 'jabatan' => 'required'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $nip = trim($this->request->getPost('nip'));
        if ($this->isNipTaken($nip)) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah terdaftar.');
        }

        $db = \Config\Database::connect();
        $id = $this->pegawaiModel->insert([
            'nip' => $nip,
            'nama' => $this->request->getPost('nama'),
            'jabatan' => $this->request->getPost('jabatan')
        ]);

        if ($id) {
            $db->table('users')->insert([
                'username' => $nip,
                'password' => password_hash($nip, PASSWORD_DEFAULT),
                'role' => 'operator',
                'id_pegawai' => $id,
                'status_aktif' => 1
            ]);
        }

        return redirect()->to(base_url('master/pegawai'))->with('message', 'Pegawai berhasil ditambahkan.');
    }

    public function update($id)
    {
        $rules = ['nip' => 'required', 'nama' => 'required', 'jabatan' => 'required'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $nip = trim($this->request->getPost('nip'));
        // Cek duplikat exclude self
        $existing = $this->pegawaiModel->where('nip', $nip)->where('id !=', $id)->first();
        if ($existing) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah digunakan pegawai lain.');
        }

        $this->pegawaiModel->update($id, [
            'nip' => $nip,
            'nama' => $this->request->getPost('nama'),
            'jabatan' => $this->request->getPost('jabatan')
        ]);

        $db = \Config\Database::connect();
        $db->table('users')->where('id_pegawai', $id)->update(['username' => $nip]);

        return redirect()->to(base_url('master/pegawai'))->with('message', 'Data pegawai diperbarui.');
    }

    public function delete($id)
    {
        $this->pegawaiModel->delete($id);
        return redirect()->to(base_url('master/pegawai'))->with('message', 'Pegawai dihapus (soft delete).');
    }

    public function export()
    {
        $pegawai = $this->pegawaiModel->where('deleted_at IS NULL')->findAll();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN DATA PEGAWAI');
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A3', 'No');
        $sheet->setCellValue('B3', 'NIP');
        $sheet->setCellValue('C3', 'Nama');
        $sheet->setCellValue('D3', 'Jabatan');

        $row = 4;
        foreach ($pegawai as $k => $p) {
            $sheet->setCellValue('A' . $row, $k + 1);
            $sheet->setCellValue('B' . $row, $p['nip']);
            $sheet->setCellValue('C' . $row, $p['nama']);
            $sheet->setCellValue('D' . $row, $p['jabatan']);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="laporan_pegawai.xlsx"');
        $writer->save('php://output');
        exit();
    }

    private function isNipTaken($nip)
    {
        $db = \Config\Database::connect();
        $countGuru = $db->table('guru')->where('nip', $nip)->countAllResults();
        $countPegawai = $db->table('pegawai')->where('nip', $nip)->countAllResults();
        return ($countGuru > 0 || $countPegawai > 0);
    }
}
