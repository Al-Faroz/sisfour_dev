<?php

namespace App\Services;

use App\Models\GuruModel;
use App\Models\JadwalGuruModel;
use App\Models\KelasModel;
use App\Models\PresensiMengajarModel;
use App\Models\TahunAjaranModel;

class PresensiMengajarService
{
    protected PresensiMengajarModel $presensiMengajarModel;
    protected JadwalGuruModel $jadwalGuruModel;
    protected GuruModel $guruModel;
    protected KelasModel $kelasModel;
    protected TahunAjaranModel $tahunAjaranModel;
    protected $db;

    public function __construct()
    {
        $this->presensiMengajarModel = new PresensiMengajarModel();
        $this->jadwalGuruModel = new JadwalGuruModel();
        $this->guruModel = new GuruModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->db = \Config\Database::connect();
    }

    public function getPresensiMengajarModel(): PresensiMengajarModel
    {
        return $this->presensiMengajarModel;
    }

    public function isJurnalExists(int $idJadwal, string $tanggal): bool
    {
        return $this->presensiMengajarModel->isJurnalExists($idJadwal, $tanggal);
    }

    /**
     * Cek apakah jurnal bisa diinput
     * 🔥 Berlaku untuk SEMUA sesi (Awal, Akhir, Non Sesi)
     */
    public function canInputJurnal(int $idJadwal, string $tanggal): array
    {
        $jadwal = $this->jadwalGuruModel->find($idJadwal);
        if (!$jadwal || $jadwal['status_jadwal'] != 'Aktif') {
            return ['allowed' => false, 'message' => 'Jadwal tidak aktif atau tidak ditemukan.', 'jadwal' => null];
        }

        // 🔥 TIDAK ADA filter sesi di sini — SEMUA sesi bisa input jurnal
        // Ini sesuai dokumen: "Presensi Mengajar berlaku untuk semua sesi tanpa kecuali"

        if ($this->presensiMengajarModel->isJurnalExists($idJadwal, $tanggal)) {
            return ['allowed' => false, 'message' => 'Jurnal untuk jadwal ini pada tanggal tersebut sudah diinput.', 'jadwal' => null];
        }

        // Time-window
        $now = new \DateTime();
        $jamMulai = new \DateTime($jadwal['jam_mulai']);
        $jamSelesai = new \DateTime($jadwal['jam_selesai']);
        $jamSelesai->modify('+15 minutes');

        if ($now < $jamMulai || $now > $jamSelesai) {
            return [
                'allowed' => false,
                'message' => 'Waktu input jurnal telah berakhir (batas ' . $jamSelesai->format('H:i') . ')',
                'jadwal' => null
            ];
        }

        return ['allowed' => true, 'jadwal' => $jadwal, 'message' => ''];
    }

    /**
     * Simpan jurnal mengajar
     * 🔥 Tidak bisa direvisi — sekali submit final
     */
    public function saveJurnal(array $data): array
    {
        if ($this->presensiMengajarModel->isJurnalExists($data['id_jadwal'], $data['tanggal'])) {
            return ['status' => false, 'message' => 'Jurnal untuk jadwal ini pada tanggal tersebut sudah diinput.'];
        }

        // 🔥 Materi WAJIB diisi
        if (empty(trim($data['materi']))) {
            return ['status' => false, 'message' => 'Materi wajib diisi.'];
        }

        $guru = $this->guruModel->find($data['id_guru']);
        if (!$guru) {
            return ['status' => false, 'message' => 'Guru tidak ditemukan.'];
        }
        $data['nama_guru_snapshot'] = $guru['nama'];

        if ($this->presensiMengajarModel->insert($data)) {
            return ['status' => true, 'message' => 'Jurnal berhasil disimpan.'];
        }

        return ['status' => false, 'message' => 'Gagal menyimpan jurnal.'];
    }

    /**
     * Ambil jurnal untuk laporan
     * 🔥 Filter berdasarkan role:
     * - Guru: hanya milik sendiri (DIRI_SENDIRI)
     * - Admin/Operator/Pimpinan: semua (SEMUA)
     * - Wali Kelas: kelas yang diampu (KELAS_DIAMPU)
     */
    public function getJurnalLaporan(?int $idGuru = null, ?int $idKelas = null, string $tanggalAwal = null, string $tanggalAkhir = null): array
    {
        if (empty($tanggalAwal) || empty($tanggalAkhir)) {
            $tanggalAwal = date('Y-m-01');
            $tanggalAkhir = date('Y-m-t');
        }

        $builder = $this->db->table('presensi_mengajar pm')
            ->select('pm.*, g.nama as nama_guru, k.nama_kelas, j.hari, j.jam_mulai, j.jam_selesai, j.sesi, mp.nama_mapel')
            ->join('guru g', 'g.id = pm.id_guru', 'left')
            ->join('kelas k', 'k.id = pm.id_kelas', 'left')
            ->join('jadwal_guru j', 'j.id = pm.id_jadwal', 'left')
            ->join('mata_pelajaran mp', 'mp.id = j.id_mapel', 'left')
            ->where('pm.tanggal >=', $tanggalAwal)
            ->where('pm.tanggal <=', $tanggalAkhir);

        if ($idGuru) {
            $builder->where('pm.id_guru', $idGuru);
        }
        if ($idKelas) {
            $builder->where('pm.id_kelas', $idKelas);
        }

        return $builder->orderBy('pm.tanggal', 'ASC')->get()->getResultArray();
    }

    /**
     * Ambil daftar kelas yang diajar oleh guru berdasarkan jadwal aktif
     */
    public function getKelasByGuru(int $idGuru, int $idTahun): array
    {
        return $this->db->table('jadwal_guru j')
            ->select('k.id, k.nama_kelas')
            ->join('kelas k', 'k.id = j.id_kelas')
            ->where('j.id_guru', $idGuru)
            ->where('j.id_tahun', $idTahun)
            ->where('j.status_jadwal', 'Aktif')
            ->groupBy('k.id')
            ->get()
            ->getResultArray();
    }
}
