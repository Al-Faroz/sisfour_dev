<?php

namespace App\Controllers;

use App\Models\JadwalGuruModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class JadwalGuru extends BaseController
{
    protected $jadwalModel;

    public function __construct()
    {
        $this->jadwalModel = new JadwalGuruModel();
    }

    public function index()
    {
        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        $tahunId = $tahunAktif['id'] ?? null;

        $data = [
            'title' => 'Jadwal Guru & Mengajar',
            'tahunAktif' => $tahunAktif,
            'jadwal' => $this->jadwalModel->getJadwalWithDetails($tahunId)
        ];

        return view('jadwal_guru_list', $data);
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'NIP_GURU');
        $sheet->setCellValue('B1', 'NAMA_KELAS');
        $sheet->setCellValue('C1', 'KODE_MAPEL');
        $sheet->setCellValue('D1', 'HARI');
        $sheet->setCellValue('E1', 'JAM_MULAI (HH:MM)');
        $sheet->setCellValue('F1', 'JAM_SELESAI (HH:MM)');
        $sheet->setCellValue('G1', 'SESI (Sesi Awal / Sesi Akhir / Non Sesi)');

        $sheet->setCellValue('A2', '196808212003122001');
        $sheet->setCellValue('B2', '7-A');
        $sheet->setCellValue('C2', 'MTK');
        $sheet->setCellValue('D2', 'Senin');
        $sheet->setCellValue('E2', '07:30');
        $sheet->setCellValue('F2', '09:00');
        $sheet->setCellValue('G2', 'Sesi Awal');

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template_import_jadwal.xlsx"');
        $writer->save('php://output');
        exit();
    }

    public function import()
    {
        $file = $this->request->getFile('file_excel');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel jadwal yang valid.');
        }

        $db = \Config\Database::connect();
        $tahunAktif = $db->table('tahun_ajaran')->where('status_aktif', 1)->get()->getRowArray();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
            unset($rows[1]);

            $errors = [];
            $batchData = [];

            foreach ($rows as $index => $row) {
                $nip = trim($row['A'] ?? '');
                $kelas = trim($row['B'] ?? '');
                $mapel = trim($row['C'] ?? '');
                $hari = trim($row['D'] ?? '');
                $mulai = trim($row['E'] ?? '');
                $selesai = trim($row['F'] ?? '');
                $sesi = trim($row['G'] ?? '');

                if (empty($nip) && empty($kelas)) {
                    continue;
                }

                // Cari ID Guru berdasarkan NIP
                $guru = $db->table('guru')->where('nip', $nip)->get()->getRowArray();
                if (!$guru) {
                    $errors[] = "Baris $index: NIP Guru '$nip' tidak ditemukan.";
                    continue;
                }

                // Cari ID Kelas berdasarkan nama_kelas
                $kls = $db->table('kelas')->where('nama_kelas', $kelas)->where('id_tahun', $tahunAktif['id'])->get()->getRowArray();
                if (!$kls) {
                    $errors[] = "Baris $index: Kelas '$kelas' tidak ditemukan pada tahun ajaran aktif.";
                    continue;
                }

                // Cari ID Mapel berdasarkan kode_mapel
                $mpl = $db->table('mata_pelajaran')->where('kode_mapel', $mapel)->get()->getRowArray();
                if (!$mpl) {
                    $errors[] = "Baris $index: Mata Pelajaran dengan kode '$mapel' tidak ditemukan.";
                    continue;
                }

                // Validasi Overlap Jam (Bentrok Guru & Bentrok Kelas di hari yang sama)
                // Rumus overlap: (StartA < EndB) AND (EndA > StartB)
                $bentrokGuru = $db->table('jadwal_guru')
                    ->where('id_guru', $guru['id'])
                    ->where('id_tahun', $tahunAktif['id'])
                    ->where('hari', $hari)
                    ->where('status_jadwal', 'Aktif')
                    ->where("'$mulai' < jam_selesai AND '$selesai' > jam_mulai", null, false)
                    ->countAllResults();

                if ($bentrokGuru > 0) {
                    $errors[] = "Baris $index: Bentrok jadwal guru '{$guru['nama']}' pada hari $hari jam $mulai - $selesai.";
                    continue;
                }

                $bentrokKelas = $db->table('jadwal_guru')
                    ->where('id_kelas', $kls['id'])
                    ->where('id_tahun', $tahunAktif['id'])
                    ->where('hari', $hari)
                    ->where('status_jadwal', 'Aktif')
                    ->where("'$mulai' < jam_selesai AND '$selesai' > jam_mulai", null, false)
                    ->countAllResults();

                if ($bentrokKelas > 0) {
                    $errors[] = "Baris $index: Bentrok jadwal kelas '$kelas' pada hari $hari jam $mulai - $selesai.";
                    continue;
                }

                $batchData[] = [
                    'id_guru' => $guru['id'],
                    'id_kelas' => $kls['id'],
                    'id_mapel' => $mpl['id'],
                    'id_tahun' => $tahunAktif['id'],
                    'hari' => $hari,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                    'sesi' => $sesi,
                    'status_jadwal' => 'Aktif'
                ];
            }

            // Stop-on-Error prinsip masterplan
            if (!empty($errors)) {
                return redirect()->back()->with('error', 'Import Jadwal dibatalkan karena ditemukan kesalahan bentrok/validasi:<br>' . implode('<br>', $errors));
            }

            if (!empty($batchData)) {
                // Nonaktifkan jadwal lama di tahun ajaran aktif sebelum memasukkan jadwal baru
                $db->table('jadwal_guru')->where('id_tahun', $tahunAktif['id'])->update(['status_jadwal' => 'Nonaktif']);

                // Insert batch jadwal baru
                $this->jadwalModel->insertBatch($batchData);
            }

            return redirect()->to(base_url('master/jadwal'))->with('message', 'Jadwal guru berhasil diimport dan diaktifkan.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel Jadwal: ' . $e->getMessage());
        }
    }
}
