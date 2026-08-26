<?php

namespace App\Controllers;

use App\Models\KelasModel;
use App\Models\TahunAjaranModel;
use App\Services\LaporanPresensiService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanPresensi extends BaseController
{
    protected LaporanPresensiService $laporanService;
    protected KelasModel $kelasModel;
    protected TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->laporanService = new LaporanPresensiService();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Halaman Matrix Presensi
     */
    public function matrix()
    {
        $kelasId = (int) $this->request->getGet('kelas_id');
        $bulan = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));

        $kelasList = $this->kelasModel->where('deleted_at IS NULL')->findAll();
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();

        $dataMatrix = [];
        if ($kelasId) {
            $dataMatrix = $this->laporanService->getMatrixData($kelasId, $bulan, $tahun);
        }

        $data = [
            'title' => 'Matrix Presensi Siswa',
            'kelasList' => $kelasList,
            'selectedKelas' => $kelasId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'dataMatrix' => $dataMatrix,
            'tahunAktif' => $tahunAktif
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $dataMatrix]);
        }

        return view('laporan_presensi_matrix', $data);
    }

    /**
     * Halaman Export Presensi
     */
    public function export()
    {
        $kelasList = $this->kelasModel->where('deleted_at IS NULL')->findAll();
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();

        $data = [
            'title' => 'Export Laporan Presensi',
            'kelasList' => $kelasList,
            'tahunAktif' => $tahunAktif
        ];

        return view('laporan_presensi_export', $data);
    }

    /**
     * Generate Excel Export
     */
    public function generate()
    {
        $jenis = $this->request->getGet('jenis'); // 'bulanan' atau 'semester'
        $kelasId = (int) $this->request->getGet('kelas_id');
        $bulan = (int) ($this->request->getGet('bulan') ?? date('m'));
        $semester = $this->request->getGet('semester');
        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if (empty($kelasId)) {
            return redirect()->back()->with('error', 'Pilih kelas terlebih dahulu.');
        }

        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($jenis == 'bulanan') {
            $data = $this->laporanService->getExportBulanan($kelasId, $bulan, $tahun);
            $this->buildExcelBulanan($sheet, $data);
        } elseif ($jenis == 'semester') {
            if (empty($semester) || !in_array($semester, ['Ganjil', 'Genap'])) {
                return redirect()->back()->with('error', 'Pilih semester terlebih dahulu.');
            }
            $data = $this->laporanService->getExportSemester($kelasId, $semester, $tahunAktif['id']);
            $this->buildExcelSemester($sheet, $data);
        } else {
            return redirect()->back()->with('error', 'Jenis export tidak valid.');
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan_presensi_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();
    }

    private function buildExcelBulanan(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $data)
    {
        $row = 1;
        $sheet->setCellValue('A' . $row, 'REKAP ABSENSI - BULAN ' . date('F Y', strtotime($data['tahun'] . '-' . $data['bulan'] . '-01')));
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $row++;

        $sheet->setCellValue('A' . $row, 'Kelas: ' . $data['nama_kelas']);
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $row += 2;

        // Header
        $sheet->setCellValue('A' . $row, 'No');
        $sheet->setCellValue('B' . $row, 'NISN');
        $sheet->setCellValue('C' . $row, 'Nama Siswa');
        $sheet->setCellValue('D' . $row, 'Kelas');
        $sheet->setCellValue('E' . $row, 'Total');
        $sheet->mergeCells('E' . $row . ':H' . $row);
        $row++;
        $sheet->setCellValue('E' . $row, 'H');
        $sheet->setCellValue('F' . $row, 'S');
        $sheet->setCellValue('G' . $row, 'I');
        $sheet->setCellValue('H' . $row, 'A');

        // Kolom tanggal (AW/AK)
        $col = 9;
        for ($day = 1; $day <= $data['total_hari']; $day++) {
            $colLetter = $this->columnLetter($col);
            $colLetterNext = $this->columnLetter($col + 1);
            $sheet->setCellValue($colLetter . $row, $day);
            $sheet->mergeCells($colLetter . $row . ':' . $colLetterNext . $row);
            $col += 2;
        }
        $row++;

        // Sub-header AW/AK
        $col = 9;
        for ($day = 1; $day <= $data['total_hari']; $day++) {
            $colLetter = $this->columnLetter($col);
            $colLetterNext = $this->columnLetter($col + 1);
            $sheet->setCellValue($colLetter . $row, 'AW');
            $sheet->setCellValue($colLetterNext . $row, 'AK');
            $col += 2;
        }
        $row++;

        // Data siswa
        $no = 1;
        foreach ($data['siswa'] as $siswa) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $siswa['nisn']);
            $sheet->setCellValue('C' . $row, $siswa['nama']);
            $sheet->setCellValue('D' . $row, $siswa['kelas']);
            $sheet->setCellValue('E' . $row, $siswa['total']['H']);
            $sheet->setCellValue('F' . $row, $siswa['total']['S']);
            $sheet->setCellValue('G' . $row, $siswa['total']['I']);
            $sheet->setCellValue('H' . $row, $siswa['total']['A']);

            $col = 9;
            for ($day = 1; $day <= $data['total_hari']; $day++) {
                $colLetter = $this->columnLetter($col);
                $colLetterNext = $this->columnLetter($col + 1);
                $status = $siswa['per_tanggal'][$day] ?? ['AW' => null, 'AK' => null];
                $sheet->setCellValue($colLetter . $row, $status['AW'] ?? '');
                $sheet->setCellValue($colLetterNext . $row, $status['AK'] ?? '');
                $col += 2;
            }
            $row++;
        }
    }

    private function buildExcelSemester(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $data)
    {
        $row = 1;
        $sheet->setCellValue('A' . $row, 'REKAP ABSENSI - SEMESTER ' . $data['semester'] . ' ' . $data['tahun']);
        $sheet->mergeCells('A' . $row . ':D' . $row);
        $row++;

        $sheet->setCellValue('A' . $row, 'Kelas: ' . $data['nama_kelas']);
        $sheet->mergeCells('A' . $row . ':D' . $row);
        $row += 2;

        // Header
        $sheet->setCellValue('A' . $row, 'No');
        $sheet->setCellValue('B' . $row, 'NISN');
        $sheet->setCellValue('C' . $row, 'Nama Siswa');
        $sheet->setCellValue('D' . $row, 'Kelas');
        $sheet->setCellValue('E' . $row, 'Total');
        $sheet->mergeCells('E' . $row . ':H' . $row);
        $row++;
        $sheet->setCellValue('E' . $row, 'H');
        $sheet->setCellValue('F' . $row, 'S');
        $sheet->setCellValue('G' . $row, 'I');
        $sheet->setCellValue('H' . $row, 'A');

        // Kolom bulan (masing-masing H/S/I/A)
        $col = 9;
        for ($bulan = $data['bulan_awal']; $bulan <= $data['bulan_akhir']; $bulan++) {
            $colLetter = $this->columnLetter($col);
            $sheet->setCellValue($colLetter . $row, $bulan);
            $sheet->mergeCells($colLetter . $row . ':' . $this->columnLetter($col + 3) . $row);
            $col += 4;
        }
        $row++;

        // Sub-header H/S/I/A per bulan
        $col = 9;
        for ($bulan = $data['bulan_awal']; $bulan <= $data['bulan_akhir']; $bulan++) {
            $colLetter = $this->columnLetter($col);
            $sheet->setCellValue($colLetter . $row, 'H');
            $sheet->setCellValue($this->columnLetter($col + 1) . $row, 'S');
            $sheet->setCellValue($this->columnLetter($col + 2) . $row, 'I');
            $sheet->setCellValue($this->columnLetter($col + 3) . $row, 'A');
            $col += 4;
        }
        $row++;

        // Data siswa
        $no = 1;
        foreach ($data['siswa'] as $siswa) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $siswa['nisn']);
            $sheet->setCellValue('C' . $row, $siswa['nama']);
            $sheet->setCellValue('D' . $row, $siswa['kelas']);
            $sheet->setCellValue('E' . $row, $siswa['total']['H']);
            $sheet->setCellValue('F' . $row, $siswa['total']['S']);
            $sheet->setCellValue('G' . $row, $siswa['total']['I']);
            $sheet->setCellValue('H' . $row, $siswa['total']['A']);

            $col = 9;
            for ($bulan = $data['bulan_awal']; $bulan <= $data['bulan_akhir']; $bulan++) {
                $dataBulan = $siswa['per_bulan'][$bulan] ?? ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
                $sheet->setCellValue($this->columnLetter($col) . $row, $dataBulan['H']);
                $sheet->setCellValue($this->columnLetter($col + 1) . $row, $dataBulan['S']);
                $sheet->setCellValue($this->columnLetter($col + 2) . $row, $dataBulan['I']);
                $sheet->setCellValue($this->columnLetter($col + 3) . $row, $dataBulan['A']);
                $col += 4;
            }
            $row++;
        }
    }

    private function columnLetter(int $col): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
    }
}
