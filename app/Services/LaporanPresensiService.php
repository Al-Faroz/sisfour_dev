<?php

namespace App\Services;

use App\Models\AnggotaKelasModel;
use App\Models\KelasModel;
use App\Models\PresensiModel;
use App\Models\SiswaModel;
use App\Models\TahunAjaranModel;

class LaporanPresensiService
{
    protected $db;
    protected PresensiModel $presensiModel;
    protected SiswaModel $siswaModel;
    protected KelasModel $kelasModel;
    protected AnggotaKelasModel $anggotaKelasModel;
    protected TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->presensiModel = new PresensiModel();
        $this->siswaModel = new SiswaModel();
        $this->kelasModel = new KelasModel();
        $this->anggotaKelasModel = new AnggotaKelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Ambil data matrix presensi per siswa per tanggal (1 bulan)
     *
     * @param int $kelasId
     * @param int $bulan (1-12)
     * @param int $tahun
     * @return array
     */
    public function getMatrixData(int $kelasId, int $bulan, int $tahun): array
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return [];
        }

        // Ambil semua siswa di kelas tersebut
        $siswaList = $this->anggotaKelasModel->getSiswaByKelas($kelasId, $tahunAktif['id']);
        if (empty($siswaList)) {
            return [];
        }

        $siswaIds = array_column($siswaList, 'id');

        // Ambil semua presensi Sesi Awal untuk siswa-siswa ini di bulan tersebut
        $presensiData = $this->db->table('presensi')
            ->whereIn('id_siswa', $siswaIds)
            ->where('sesi', 'Sesi Awal')
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->get()
            ->getResultArray();

        // Buat map presensi per siswa: [id_siswa][tanggal] = status
        $presensiMap = [];
        foreach ($presensiData as $p) {
            $presensiMap[$p['id_siswa']][$p['tanggal']] = $p['status'];
        }

        // Jumlah hari dalam bulan
        $totalHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

        $result = [];
        foreach ($siswaList as $siswa) {
            $row = [
                'id' => $siswa['id'],
                'nisn' => $siswa['nisn'],
                'nama' => $siswa['nama'],
                'total' => ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0],
                'per_tanggal' => []
            ];

            // Inisialisasi per tanggal
            for ($day = 1; $day <= $totalHari; $day++) {
                $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
                $status = $presensiMap[$siswa['id']][$tanggal] ?? null;
                $row['per_tanggal'][$day] = $status;

                // Akumulasi total
                if ($status && in_array($status, ['Hadir', 'Sakit', 'Izin', 'Alpha'])) {
                    $key = $this->statusToKey($status);
                    $row['total'][$key]++;
                }
            }

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Ambil data untuk export per bulan (dengan AW/AK per tanggal)
     *
     * @param int $kelasId
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function getExportBulanan(int $kelasId, int $bulan, int $tahun): array
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return [];
        }

        $siswaList = $this->anggotaKelasModel->getSiswaByKelas($kelasId, $tahunAktif['id']);
        if (empty($siswaList)) {
            return [];
        }

        $siswaIds = array_column($siswaList, 'id');

        // Ambil semua presensi (Sesi Awal & Sesi Akhir) untuk siswa-siswa ini di bulan tersebut
        $presensiData = $this->db->table('presensi')
            ->whereIn('id_siswa', $siswaIds)
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->get()
            ->getResultArray();

        // Map per siswa: [id_siswa][tanggal]['AW'] = status, ['AK'] = status
        $presensiMap = [];
        foreach ($presensiData as $p) {
            $sesiKey = ($p['sesi'] == 'Sesi Awal') ? 'AW' : 'AK';
            $presensiMap[$p['id_siswa']][$p['tanggal']][$sesiKey] = $p['status'];
        }

        $totalHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

        $result = [];
        foreach ($siswaList as $siswa) {
            $row = [
                'id' => $siswa['id'],
                'nisn' => $siswa['nisn'],
                'nama' => $siswa['nama'],
                'kelas' => $siswa['nama_kelas'] ?? '-',
                'total' => ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0],
                'per_tanggal' => []
            ];

            for ($day = 1; $day <= $totalHari; $day++) {
                $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
                $aw = $presensiMap[$siswa['id']][$tanggal]['AW'] ?? null;
                $ak = $presensiMap[$siswa['id']][$tanggal]['AK'] ?? null;
                $row['per_tanggal'][$day] = ['AW' => $aw, 'AK' => $ak];

                // Akumulasi total hanya dari Sesi Awal
                if ($aw && in_array($aw, ['Hadir', 'Sakit', 'Izin', 'Alpha'])) {
                    $key = $this->statusToKey($aw);
                    $row['total'][$key]++;
                }
            }

            $result[] = $row;
        }

        return [
            'siswa' => $result,
            'total_hari' => $totalHari,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'nama_kelas' => $this->kelasModel->find($kelasId)['nama_kelas'] ?? '-'
        ];
    }

    /**
     * Ambil data untuk export per semester (6 bulan)
     *
     * @param int $kelasId
     * @param string $semester 'Ganjil' atau 'Genap'
     * @param int $tahunAjaranId
     * @return array
     */
    public function getExportSemester(int $kelasId, string $semester, int $tahunAjaranId): array
    {
        // Tentukan rentang bulan
        if ($semester == 'Ganjil') {
            $bulanAwal = 7;
            $bulanAkhir = 12;
        } else { // Genap
            $bulanAwal = 1;
            $bulanAkhir = 6;
        }

        // Ambil tahun dari tahun ajaran (asumsi nama_tahun berisi '2025/2026')
        $tahunAjaran = $this->tahunAjaranModel->find($tahunAjaranId);
        if (!$tahunAjaran) {
            return [];
        }
        // Ambil tahun awal dari '2025/2026'
        preg_match('/(\d{4})\//', $tahunAjaran['nama_tahun'], $matches);
        $tahunAwal = (int) ($matches[1] ?? date('Y'));
        // Untuk semester genap, tahun bisa berubah di bulan Januari
        $tahun = ($semester == 'Genap') ? $tahunAwal + 1 : $tahunAwal;

        $siswaList = $this->anggotaKelasModel->getSiswaByKelas($kelasId, $tahunAjaranId);
        if (empty($siswaList)) {
            return [];
        }

        $siswaIds = array_column($siswaList, 'id');

        // Ambil semua presensi Sesi Awal untuk siswa-siswa ini di rentang bulan
        $presensiData = $this->db->table('presensi')
            ->whereIn('id_siswa', $siswaIds)
            ->where('sesi', 'Sesi Awal')
            ->where('MONTH(tanggal) >=', $bulanAwal)
            ->where('MONTH(tanggal) <=', $bulanAkhir)
            ->where('YEAR(tanggal)', $tahun)
            ->get()
            ->getResultArray();

        // Map per siswa: [id_siswa][bulan][status] = count
        $bulanMap = [];
        foreach ($presensiData as $p) {
            $bulan = (int) date('n', strtotime($p['tanggal']));
            $status = $p['status'];
            if (!isset($bulanMap[$p['id_siswa']][$bulan])) {
                $bulanMap[$p['id_siswa']][$bulan] = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
            }
            $key = $this->statusToKey($status);
            $bulanMap[$p['id_siswa']][$bulan][$key]++;
        }

        $result = [];
        foreach ($siswaList as $siswa) {
            $row = [
                'id' => $siswa['id'],
                'nisn' => $siswa['nisn'],
                'nama' => $siswa['nama'],
                'kelas' => $siswa['nama_kelas'] ?? '-',
                'total' => ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0],
                'per_bulan' => []
            ];

            for ($bulan = $bulanAwal; $bulan <= $bulanAkhir; $bulan++) {
                $data = $bulanMap[$siswa['id']][$bulan] ?? ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
                $row['per_bulan'][$bulan] = $data;

                // Akumulasi total
                $row['total']['H'] += $data['H'];
                $row['total']['S'] += $data['S'];
                $row['total']['I'] += $data['I'];
                $row['total']['A'] += $data['A'];
            }

            $result[] = $row;
        }

        return [
            'siswa' => $result,
            'bulan_awal' => $bulanAwal,
            'bulan_akhir' => $bulanAkhir,
            'nama_kelas' => $this->kelasModel->find($kelasId)['nama_kelas'] ?? '-',
            'semester' => $semester,
            'tahun' => $tahun
        ];
    }

    /**
     * Konversi status ke key total
     */
    private function statusToKey(string $status): string
    {
        $map = [
            'Hadir' => 'H',
            'Sakit' => 'S',
            'Izin' => 'I',
            'Alpha' => 'A'
        ];
        return $map[$status] ?? 'A';
    }
}
