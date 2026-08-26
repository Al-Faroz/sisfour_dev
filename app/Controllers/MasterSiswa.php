<?php

namespace App\Controllers;

use App\Models\KelasModel;
use App\Models\SiswaModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MasterSiswa extends BaseController
{
    protected $siswaModel;
    protected $kelasModel;

    public function __construct()
    {
        $this->siswaModel = new SiswaModel();
        $this->kelasModel = new KelasModel();
    }

    public function index()
    {
        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        $tahunId = $tahunAktif['id'] ?? null;

        // Konversi ke int atau null
        $tingkat = $this->request->getGet('tingkat') ? (int) $this->request->getGet('tingkat') : null;
        $kelasId = $this->request->getGet('kelas_id') ? (int) $this->request->getGet('kelas_id') : null;

        $data = [
            'title' => 'Data Siswa',
            'tingkat' => $tingkat,
            'kelas_id' => $kelasId,
            'kelasList' => $this->kelasModel->where('deleted_at IS NULL')->findAll(),
            'siswa' => $this->siswaModel->getSiswaByFilter($tingkat, $kelasId, $tahunId)
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data['siswa']]);
        }

        return view('master_siswa_list', $data);
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'NIS');
        $sheet->setCellValue('B1', 'NISN');
        $sheet->setCellValue('C1', 'NAMA LENGKAP');
        $sheet->setCellValue('D1', 'JENIS KELAMIN (L/P)');
        $sheet->setCellValue('E1', 'TEMPAT LAHIR');
        $sheet->setCellValue('F1', 'TANGGAL LAHIR (YYYY-MM-DD)');
        $sheet->setCellValue('G1', 'ALAMAT');

        $sheet->setCellValue('A2', '12345');
        $sheet->setCellValue('B2', '9876543210');
        $sheet->setCellValue('C2', 'Ahmad Fauzi');
        $sheet->setCellValue('D2', 'L');
        $sheet->setCellValue('E2', 'Jombang');
        $sheet->setCellValue('F2', '2008-01-15');
        $sheet->setCellValue('G2', 'Jl. Merdeka No. 10');

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_import_siswa.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }

    public function import()
    {
        $file = $this->request->getFile('file_excel');
        $kelasId = $this->request->getPost('id_kelas');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel yang valid.');
        }

        if (empty($kelasId)) {
            return redirect()->back()->with('error', 'Pilih kelas tujuan import terlebih dahulu.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
            unset($rows[1]);

            $errors = [];
            $batchData = [];
            $db = \Config\Database::connect();
            $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();

            if (!$tahunAktif) {
                return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
            }

            foreach ($rows as $index => $row) {
                $nis = trim($row['A'] ?? '');
                $nisn = trim($row['B'] ?? '');
                $nama = trim($row['C'] ?? '');
                $jenisKelamin = strtoupper(trim($row['D'] ?? ''));
                $tempatLahir = trim($row['E'] ?? '');
                $tanggalLahir = trim($row['F'] ?? null);
                $alamat = trim($row['G'] ?? '');

                if (empty($nis) && empty($nisn) && empty($nama)) {
                    continue;
                }

                if (empty($nis) || empty($nisn) || empty($nama) || empty($jenisKelamin)) {
                    $errors[] = "Baris $index: Kolom NIS, NISN, Nama, atau Jenis Kelamin wajib diisi.";
                    continue;
                }

                $exists = $this->siswaModel->where('nisn', $nisn)->first();
                if ($exists) {
                    $errors[] = "Baris $index: NISN $nisn sudah terdaftar di database.";
                    continue;
                }

                $batchData[] = [
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'nama' => $nama,
                    'jenis_kelamin' => $jenisKelamin,
                    'tempat_lahir' => $tempatLahir,
                    'tanggal_lahir' => !empty($tanggalLahir) ? $tanggalLahir : null,
                    'alamat' => $alamat,
                    'status_aktif' => 'Aktif'
                ];
            }

            if (!empty($errors)) {
                return redirect()->back()->with('error', 'Import dibatalkan karena ditemukan kesalahan (Stop-on-Error):<br>' . implode('<br>', $errors));
            }

            if (!empty($batchData)) {
                foreach ($batchData as $dataSiswa) {
                    $siswaId = $this->siswaModel->insert($dataSiswa);
                    if ($siswaId) {
                        $db->table('anggota_kelas')->insert([
                            'id_siswa' => $siswaId,
                            'id_kelas' => $kelasId,
                            'id_tahun' => $tahunAktif['id']
                        ]);

                        $db->table('users')->insert([
                            'username' => $dataSiswa['nisn'],
                            'password' => password_hash($dataSiswa['nisn'], PASSWORD_DEFAULT),
                            'role' => 'siswa',
                            'id_siswa' => $siswaId,
                            'status_aktif' => 1
                        ]);
                    }
                }
            }

            return redirect()->to(base_url('master/siswa?kelas_id=' . $kelasId))->with('message', 'Data siswa berhasil diimport.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $rules = [
            'nis' => 'required',
            'nisn' => 'required',
            'nama' => 'required',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'id_kelas' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal, periksa inputan wajib.');
        }

        $nisn = trim($this->request->getPost('nisn'));
        $db = \Config\Database::connect();

        $existing = $this->siswaModel->where('nisn', $nisn)->first();
        if ($existing) {
            return redirect()->back()->withInput()->with('error', 'NISN tersebut sudah terdaftar di database.');
        }

        $siswaId = $this->siswaModel->insert([
            'nis' => trim($this->request->getPost('nis')),
            'nisn' => $nisn,
            'nama' => trim($this->request->getPost('nama')),
            'jenis_kelamin' => $this->request->getPost('jenis_kelamin'),
            'tempat_lahir' => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'alamat' => $this->request->getPost('alamat'),
            'no_telepon' => $this->request->getPost('no_telepon'),
            'nik' => $this->request->getPost('nik'),
            'status_aktif' => 'Aktif'
        ]);

        if ($siswaId) {
            $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
            if ($tahunAktif) {
                $db->table('anggota_kelas')->insert([
                    'id_siswa' => $siswaId,
                    'id_kelas' => $this->request->getPost('id_kelas'),
                    'id_tahun' => $tahunAktif['id']
                ]);
            }

            $db->table('users')->insert([
                'username' => $nisn,
                'password' => password_hash($nisn, PASSWORD_DEFAULT),
                'role' => 'siswa',
                'id_siswa' => $siswaId,
                'status_aktif' => 1
            ]);
        }

        return redirect()->to(base_url('master/siswa'))->with('message', 'Data siswa berhasil ditambahkan.');
    }

    /**
     * Update data siswa + upload foto dengan auto-compress & resize 3:4
     */
    public function update($id)
    {
        $rules = [
            'nis' => 'required',
            'nisn' => 'required',
            'nama' => 'required',
            'jenis_kelamin' => 'required|in_list[L,P]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal.');
        }

        $nisn = trim($this->request->getPost('nisn'));

        $updateData = [
            'nis' => trim($this->request->getPost('nis')),
            'nisn' => $nisn,
            'nama' => trim($this->request->getPost('nama')),
            'jenis_kelamin' => $this->request->getPost('jenis_kelamin'),
            'tempat_lahir' => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'alamat' => $this->request->getPost('alamat'),
            'no_telepon' => $this->request->getPost('no_telepon'),
            'nik' => $this->request->getPost('nik'),
            'status_aktif' => $this->request->getPost('status_aktif')
        ];

        // Upload & kompresi foto
        $foto = $this->request->getFile('foto');
        if ($foto && $foto->isValid() && !$foto->hasMoved()) {
            $uploadService = new \App\Services\UploadService();
            $result = $uploadService->compressAndResize(
                $foto,
                FCPATH . 'uploads/foto_siswa/',
                'siswa',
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

        $this->siswaModel->update($id, $updateData);

        $db = \Config\Database::connect();
        $db->table('users')->where('id_siswa', $id)->update(['username' => $nisn]);

        return redirect()->to(base_url('master/siswa'))->with('message', 'Data siswa berhasil diperbarui.');
    }

    public function export()
    {
        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        $tahunId = $tahunAktif['id'] ?? null;

        // Konversi ke int atau null
        $tingkat = $this->request->getGet('tingkat') ? (int) $this->request->getGet('tingkat') : null;
        $kelasId = $this->request->getGet('kelas_id') ? (int) $this->request->getGet('kelas_id') : null;

        $siswaList = $this->siswaModel->getSiswaByFilter($tingkat, $kelasId, $tahunId);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'LAPORAN DATA SISWA MTsN 4 JOMBANG');
        $sheet->mergeCells('A1:G1');

        $sheet->setCellValue('A3', 'No');
        $sheet->setCellValue('B3', 'NIS');
        $sheet->setCellValue('C3', 'NISN');
        $sheet->setCellValue('D3', 'Nama Lengkap');
        $sheet->setCellValue('E3', 'JK');
        $sheet->setCellValue('F3', 'Kelas');
        $sheet->setCellValue('G3', 'Status');

        $rowNum = 4;
        foreach ($siswaList as $key => $s) {
            $sheet->setCellValue('A' . $rowNum, $key + 1);
            $sheet->setCellValue('B' . $rowNum, $s['nis']);
            $sheet->setCellValue('C' . $rowNum, $s['nisn']);
            $sheet->setCellValue('D' . $rowNum, $s['nama']);
            $sheet->setCellValue('E' . $rowNum, $s['jenis_kelamin']);
            $sheet->setCellValue('F' . $rowNum, $s['nama_kelas'] ?? '-');
            $sheet->setCellValue('G' . $rowNum, $s['status_aktif']);
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan_data_siswa_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }

    public function delete($id)
    {
        $this->siswaModel->delete($id);
        return redirect()->to(base_url('master/siswa'))->with('message', 'Data siswa berhasil dihapus.');
    }

    /**
     * Proses Pindah Kelas (update anggota_kelas)
     * Hanya untuk Admin & Operator
     */
    public function pindahKelas($idSiswa)
    {
        // Cek hak akses (hanya Admin & Operator)
        $role = session()->get('role');
        if (!in_array($role, ['admin', 'operator'])) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk pindah kelas.');
        }

        $idKelasTujuan = $this->request->getPost('id_kelas_tujuan');
        if (empty($idKelasTujuan)) {
            return redirect()->back()->with('error', 'Pilih kelas tujuan terlebih dahulu.');
        }

        $db = \Config\Database::connect();

        // Ambil tahun ajaran aktif
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        // Cek apakah siswa terdaftar di anggota_kelas pada tahun aktif
        $anggota = $db->table('anggota_kelas')
            ->where('id_siswa', $idSiswa)
            ->where('id_tahun', $tahunAktif['id'])
            ->get()
            ->getRowArray();

        if (!$anggota) {
            return redirect()->back()->with('error', 'Siswa tidak terdaftar di kelas manapun pada tahun ajaran ini.');
        }

        // Cek apakah kelas tujuan sama dengan kelas saat ini
        if ($anggota['id_kelas'] == $idKelasTujuan) {
            return redirect()->back()->with('error', 'Siswa sudah berada di kelas tersebut.');
        }

        // Validasi: kelas tujuan harus ada dan belum dihapus
        $kelasTujuan = $db->table('kelas')
            ->where('id', $idKelasTujuan)
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (!$kelasTujuan) {
            return redirect()->back()->with('error', 'Kelas tujuan tidak ditemukan.');
        }

        // Update anggota_kelas
        $db->table('anggota_kelas')
            ->where('id_siswa', $idSiswa)
            ->where('id_tahun', $tahunAktif['id'])
            ->update(['id_kelas' => $idKelasTujuan]);

        // Catat log aktivitas (jika service tersedia)
        if (class_exists('\App\Services\LogActivityService')) {
            $logService = new \App\Services\LogActivityService();
            $logService->logActivity(
                session()->get('id_user'),
                'pindah_kelas',
                'Master Siswa',
                'Siswa ID ' . $idSiswa . ' pindah ke kelas ID ' . $idKelasTujuan
            );
        }

        return redirect()->to(base_url('master/siswa'))->with('message', 'Siswa berhasil dipindahkan ke kelas baru.');
    }
}
