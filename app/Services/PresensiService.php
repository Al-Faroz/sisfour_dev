<?php

namespace App\Services;

use App\Models\AnggotaKelasModel;
use App\Models\JadwalGuruModel;
use App\Models\KelasModel;
use App\Models\PresensiModel;
use App\Models\SiswaModel;
use App\Models\TahunAjaranModel;

class PresensiService
{
    protected PresensiModel $presensiModel;
    protected SiswaModel $siswaModel;
    protected KelasModel $kelasModel;
    protected TahunAjaranModel $tahunAjaranModel;
    protected JadwalGuruModel $jadwalGuruModel;
    protected AnggotaKelasModel $anggotaKelasModel;
    protected $db;

    public function __construct()
    {
        $this->presensiModel = new PresensiModel();
        $this->siswaModel = new SiswaModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->jadwalGuruModel = new JadwalGuruModel();
        $this->anggotaKelasModel = new AnggotaKelasModel();
        $this->db = \Config\Database::connect();
    }

    public function getPresensiModel(): PresensiModel
    {
        return $this->presensiModel;
    }

    public function getPresensiByKelasTanggal(int $idKelas, string $tanggal, string $sesi): array
    {
        return $this->presensiModel->getPresensiByKelasTanggal($idKelas, $tanggal, $sesi);
    }

    /**
     * Cek apakah guru boleh input presensi siswa
     *
     * @param int $idGuru ID guru yang akan input
     * @param int $idKelas ID kelas
     * @param string $tanggal Tanggal (Y-m-d)
     * @param string $sesi 'Sesi Awal' atau 'Sesi Akhir'
     * @return array ['allowed' => bool, 'message' => string, 'jadwal' => array|null]
     */
    public function canInputPresensi(int $idGuru, int $idKelas, string $tanggal, string $sesi): array
    {
        $hari = date('l', strtotime($tanggal));
        $hariIndo = $this->convertDayToIndo($hari);

        // 🔥 PERBAIKAN: Cek jadwal guru di kelas & sesi yang diminta
        $jadwal = $this->db->table('jadwal_guru')
            ->where('id_guru', $idGuru)
            ->where('id_kelas', $idKelas)
            ->where('hari', $hariIndo)
            ->where('sesi', $sesi) // 🔥 Sesi harus sesuai (Awal/Akhir)
            ->where('status_jadwal', 'Aktif')
            ->get()
            ->getRowArray();

        if (!$jadwal) {
            return ['allowed' => false, 'message' => 'Anda tidak memiliki jadwal di kelas ini pada sesi tersebut.', 'jadwal' => null];
        }

        // 🔥 PERBAIKAN: Cek apakah sesi adalah 'Non Sesi' → TIDAK BOLEH input presensi siswa

        if ($jadwal['sesi'] === 'Non Sesi') {
            return ['allowed' => false, 'message' => 'Jadwal Non Sesi tidak memiliki kewajiban presensi siswa.', 'jadwal' => null];
        }

        // Time-window: jam_mulai sampai jam_selesai + 15 menit
        $now = new \DateTime();
        $jamMulai = new \DateTime($jadwal['jam_mulai']);
        $jamSelesai = new \DateTime($jadwal['jam_selesai']);
        $jamSelesai->modify('+15 minutes');

        if ($now < $jamMulai || $now > $jamSelesai) {
            return [
                'allowed' => false,
                'message' => 'Waktu presensi telah berakhir (batas ' . $jamSelesai->format('H:i') . ')',
                'jadwal' => null
            ];
        }

        return ['allowed' => true, 'jadwal' => $jadwal, 'message' => ''];
    }

    /**
     * Simpan presensi siswa
     */
    public function savePresensi(array $data): array
    {
        // 🔥 Cek unique key: (id_siswa, tanggal, sesi)
        if ($this->presensiModel->isPresensiExists($data['id_siswa'], $data['tanggal'], $data['sesi'])) {
            return ['status' => false, 'message' => 'Presensi siswa ini sudah dicatat pada tanggal dan sesi tersebut.'];
        }

        $siswa = $this->siswaModel->find($data['id_siswa']);
        if (!$siswa) {
            return ['status' => false, 'message' => 'Siswa tidak ditemukan.'];
        }

        $data['nama_siswa_snapshot'] = $siswa['nama'];

        if ($this->presensiModel->insert($data)) {
            return ['status' => true, 'message' => 'Presensi berhasil disimpan.'];
        }

        return ['status' => false, 'message' => 'Gagal menyimpan presensi.'];
    }

    /**
     * Revisi presensi siswa
     * 🔥 HANYA untuk Wali Kelas, Admin, Operator (GURU TIDAK BISA)
     */
    public function revisiPresensi(int $idPresensi, string $statusBaru, int $idUser): array
    {
        $presensi = $this->presensiModel->find($idPresensi);
        if (!$presensi) {
            return ['status' => false, 'message' => 'Data presensi tidak ditemukan.'];
        }

        $this->presensiModel->update($idPresensi, ['status' => $statusBaru]);

        if (class_exists('\App\Services\LogActivityService')) {
            $logService = new \App\Services\LogActivityService();
            $logService->logActivity(
                $idUser,
                'revisi_presensi_siswa',
                'Presensi Siswa',
                'Revisi status presensi ID ' . $idPresensi . ' menjadi ' . $statusBaru
            );
        }

        return ['status' => true, 'message' => 'Presensi berhasil direvisi.'];
    }

    /**
     * EWS Radar: siswa dengan ≥3 Alpha dalam 14 hari terakhir
     * 🔥 HANYA dari Sesi Awal
     */
    public function getEWSRadar(?int $idKelas = null, ?int $idGuru = null, string $role = ''): array
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return [];
        }

        $tanggalMulai = date('Y-m-d', strtotime('-14 days'));
        $tanggalSekarang = date('Y-m-d');

        $builderSiswa = $this->db->table('siswa s')
            ->select('s.id, s.nisn, s.nama, s.jenis_kelamin, k.nama_kelas')
            ->join('anggota_kelas ak', 'ak.id_siswa = s.id')
            ->join('kelas k', 'k.id = ak.id_kelas')
            ->where('s.status_aktif', 'Aktif')
            ->where('s.deleted_at IS NULL')
            ->where('ak.id_tahun', $tahunAktif['id']);

        if ($idKelas) {
            $builderSiswa->where('ak.id_kelas', $idKelas);
        }

        // 🔥 Untuk guru (bukan admin/operator/bk), hanya lihat kelas yang diampu
        if ($role === 'guru' && $idGuru) {
            $kelasDiampu = $this->db->table('mapping_wali_kelas')
                ->where('id_guru', $idGuru)
                ->where('id_tahun', $tahunAktif['id'])
                ->where('deleted_at IS NULL')
                ->get()
                ->getResultArray();
            $kelasIds = array_column($kelasDiampu, 'id_kelas');
            if (!empty($kelasIds)) {
                $builderSiswa->whereIn('ak.id_kelas', $kelasIds);
            } else {
                return []; // Guru bukan wali kelas, tidak bisa lihat EWS
            }
        }

        // 🔥 BK, Admin, Operator, Pimpinan bisa lihat semua (SEMUA)
        // Tidak perlu filter tambahan

        $siswaList = $builderSiswa->get()->getResultArray();

        $result = [];
        foreach ($siswaList as $siswa) {
            // 🔥 HANYA dari Sesi Awal
            $countAlpha = $this->presensiModel
                ->where('id_siswa', $siswa['id'])
                ->where('status', 'Alpha')
                ->where('sesi', 'Sesi Awal')
                ->where('tanggal >=', $tanggalMulai)
                ->countAllResults();

            if ($countAlpha >= 3) {
                $result[] = [
                    'siswa' => $siswa,
                    'total_alpha' => $countAlpha,
                    'periode' => $tanggalMulai . ' s.d ' . $tanggalSekarang
                ];
            }
        }

        return $result;
    }

    /**
     * Rekap presensi siswa per bulan
     */
    public function getRekapPresensiSiswa(int $idSiswa, string $bulan, int $tahun): array
    {
        // 🔥 Ambil SEMUA sesi, tapi untuk total hanya Sesi Awal
        $presensi = $this->presensiModel
            ->where('id_siswa', $idSiswa)
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->findAll();

        $rekap = [
            'Hadir' => 0,
            'Sakit' => 0,
            'Izin' => 0,
            'Alpha' => 0,
            'total' => 0,
            'data' => []
        ];

        foreach ($presensi as $p) {
            // 🔥 HANYA Sesi Awal yang dihitung di total
            if ($p['sesi'] === 'Sesi Awal') {
                $rekap[$p['status']]++;
                $rekap['total']++;
            }
            $rekap['data'][] = $p;
        }

        return $rekap;
    }

    private function convertDayToIndo(string $day): string
    {
        $map = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu'
        ];
        return $map[$day] ?? $day;
    }
}
