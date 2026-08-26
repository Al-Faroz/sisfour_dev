<?php

namespace App\Controllers;

use App\Models\GuruModel;
use App\Models\JadwalGuruModel;
use App\Models\KelasModel;
use App\Models\TahunAjaranModel;
use App\Services\GeofencingService;
use App\Services\PresensiMengajarService;

class PresensiMengajar extends BaseController
{
    protected PresensiMengajarService $presensiMengajarService;
    protected JadwalGuruModel $jadwalGuruModel;
    protected KelasModel $kelasModel;
    protected TahunAjaranModel $tahunAjaranModel;
    protected GuruModel $guruModel;
    protected $db;

    public function __construct()
    {
        $this->presensiMengajarService = new PresensiMengajarService();
        $this->jadwalGuruModel = new JadwalGuruModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->guruModel = new GuruModel();
        $this->db = \Config\Database::connect();
    }

    public function index()
    {
        $role = session()->get('role');
        $idGuru = (int) session()->get('id_guru');
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();

        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $hari = date('l');
        $hariIndo = $this->convertDayToIndo($hari);

        if (in_array($role, ['admin', 'operator'])) {
            // Admin/Operator bisa input semua jadwal hari ini
            $jadwalList = $this->db->table('jadwal_guru j')
                ->select('j.*, g.nama as nama_guru, k.nama_kelas, mp.nama_mapel')
                ->join('guru g', 'g.id = j.id_guru', 'left')
                ->join('kelas k', 'k.id = j.id_kelas', 'left')
                ->join('mata_pelajaran mp', 'mp.id = j.id_mapel', 'left')
                ->where('j.hari', $hariIndo)
                ->where('j.id_tahun', $tahunAktif['id'])
                ->where('j.status_jadwal', 'Aktif')
                ->get()
                ->getResultArray();
            $canInput = true;
        } elseif ($role === 'pimpinan') {
            // Pimpinan bisa input jurnal sendiri jika punya jadwal
            $jadwalList = $this->db->table('jadwal_guru j')
                ->select('j.*, g.nama as nama_guru, k.nama_kelas, mp.nama_mapel')
                ->join('guru g', 'g.id = j.id_guru', 'left')
                ->join('kelas k', 'k.id = j.id_kelas', 'left')
                ->join('mata_pelajaran mp', 'mp.id = j.id_mapel', 'left')
                ->where('j.hari', $hariIndo)
                ->where('j.id_guru', $idGuru)
                ->where('j.id_tahun', $tahunAktif['id'])
                ->where('j.status_jadwal', 'Aktif')
                ->get()
                ->getResultArray();
            $canInput = true;
        } elseif ($role === 'guru') {
            // Guru hanya lihat jadwal sendiri
            $jadwalList = $this->db->table('jadwal_guru j')
                ->select('j.*, g.nama as nama_guru, k.nama_kelas, mp.nama_mapel')
                ->join('guru g', 'g.id = j.id_guru', 'left')
                ->join('kelas k', 'k.id = j.id_kelas', 'left')
                ->join('mata_pelajaran mp', 'mp.id = j.id_mapel', 'left')
                ->where('j.hari', $hariIndo)
                ->where('j.id_guru', $idGuru)
                ->where('j.id_tahun', $tahunAktif['id'])
                ->where('j.status_jadwal', 'Aktif')
                ->get()
                ->getResultArray();
            $canInput = true;
        } else {
            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses.');
        }

        $data = [
            'title' => 'Presensi Mengajar',
            'jadwalList' => $jadwalList,
            'canInput' => $canInput,
            'role' => $role,
            'hari' => $hariIndo
        ];

        return view('presensi_mengajar_index', $data);
    }

    private function convertDayToIndo($day)
    {
        $map = [
            'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu'
        ];
        return $map[$day] ?? $day;
    }

    /**
     * Halaman input jurnal mengajar
     * 🔥 Berlaku untuk SEMUA sesi (Awal, Akhir, Non Sesi)
     */
    public function input(int $idJadwal)
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $jadwal = $this->jadwalGuruModel
            ->select('jadwal_guru.*, guru.nama as nama_guru, kelas.nama_kelas, mata_pelajaran.nama_mapel')
            ->join('guru', 'guru.id = jadwal_guru.id_guru', 'left')
            ->join('kelas', 'kelas.id = jadwal_guru.id_kelas', 'left')
            ->join('mata_pelajaran', 'mata_pelajaran.id = jadwal_guru.id_mapel', 'left')
            ->where('jadwal_guru.id', $idJadwal)
            ->first();

        if (!$jadwal || $jadwal['status_jadwal'] != 'Aktif') {
            return redirect()->back()->with('error', 'Jadwal tidak aktif atau tidak ditemukan.');
        }

        $idGuruSession = (int) session()->get('id_guru');
        if ($idGuruSession != $jadwal['id_guru']) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke jadwal ini.');
        }

        $tanggal = $this->request->getGet('tanggal') ?? date('Y-m-d');
        $isExists = $this->presensiMengajarService->isJurnalExists($idJadwal, $tanggal);

        $data = [
            'title' => 'Input Jurnal Mengajar',
            'jadwal' => $jadwal,
            'tanggal' => $tanggal,
            'is_exists' => $isExists,
            'tahunAktif' => $tahunAktif
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data]);
        }

        return view('presensi_mengajar_input', $data);
    }

    /**
     * Simpan jurnal mengajar (POST)
     * 🔥 Tidak bisa direvisi setelah submit
     */
    public function save()
    {
        $rules = [
            'id_jadwal' => 'required|numeric',
            'tanggal' => 'required|valid_date',
            'status' => 'required|in_list[Hadir,Izin,Sakit]',
            'materi' => 'required',
            'latitude' => 'permit_empty|numeric',
            'longitude' => 'permit_empty|numeric'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Validasi gagal.',
                'errors' => $this->validator->getErrors()
            ])->setStatusCode(400);
        }

        $idJadwal = (int) $this->request->getPost('id_jadwal');
        $tanggal = $this->request->getPost('tanggal');
        $status = $this->request->getPost('status');
        $materi = $this->request->getPost('materi');

        $idGuru = (int) session()->get('id_guru');
        $role = session()->get('role');

        // Hak akses
        if (!in_array($role, ['admin', 'operator', 'pimpinan', 'guru'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki izin.'
            ])->setStatusCode(403);
        }

        // Validasi jadwal & time-window
        $cek = $this->presensiMengajarService->canInputJurnal($idJadwal, $tanggal);
        if (!$cek['allowed']) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $cek['message']
            ])->setStatusCode(400);
        }

        // 🔥 GEOFENCING: Hanya jika status = Hadir dan role = guru (bukan admin/operator/pimpinan)
        if ($status == 'Hadir' && !in_array($role, ['admin', 'operator', 'pimpinan'])) {
            $geofencingService = new GeofencingService();
            if ($geofencingService->isGeofencingActive()) {
                $lat = $this->request->getPost('latitude');
                $lng = $this->request->getPost('longitude');
                if (empty($lat) || empty($lng)) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'message' => 'Lokasi tidak terdeteksi. Harap aktifkan GPS dan izinkan akses lokasi.'
                    ])->setStatusCode(400);
                }
                if (!$geofencingService->isWithinRadius((float) $lat, (float) $lng)) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'message' => 'Anda berada di luar radius sekolah. Presensi Hadir hanya bisa dilakukan di dalam radius sekolah.'
                    ])->setStatusCode(403);
                }
            }
        }

        // Simpan
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Tidak ada tahun ajaran aktif.'
            ])->setStatusCode(400);
        }

        $jadwal = $this->jadwalGuruModel->find($idJadwal);

        $data = [
            'id_guru' => $jadwal['id_guru'],
            'id_jadwal' => $idJadwal,
            'id_kelas' => $jadwal['id_kelas'],
            'id_tahun' => $tahunAktif['id'],
            'tanggal' => $tanggal,
            'status' => $status,
            'materi' => $materi
        ];

        $result = $this->presensiMengajarService->saveJurnal($data);

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON($result);
        }

        return redirect()->back()->with($result['status'] ? 'message' : 'error', $result['message']);
    }

    /**
     * Laporan jurnal mengajar
     * 🔥 Akses: Guru (DIRI_SENDIRI), Admin/Operator/Pimpinan (SEMUA), Wali Kelas (KELAS_DIAMPU)
     */
    public function laporan()
    {
        $role = session()->get('role');
        $idGuru = (int) session()->get('id_guru');
        $idGuruFilter = $this->request->getGet('guru_id') ? (int) $this->request->getGet('guru_id') : null;
        $idKelasFilter = $this->request->getGet('kelas_id') ? (int) $this->request->getGet('kelas_id') : null;
        $tanggalAwal = $this->request->getGet('tanggal_awal') ?? date('Y-m-01');
        $tanggalAkhir = $this->request->getGet('tanggal_akhir') ?? date('Y-m-t');

        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        // Tentukan filter berdasarkan role
        $isGuru = in_array($role, ['guru']);
        $isPimpinan = ($role === 'pimpinan');

        if ($isGuru || $isPimpinan) {
            // Guru & Pimpinan: hanya lihat diri sendiri (untuk input jurnal)
            // Tapi untuk laporan, Pimpinan bisa lihat semua (SEMUA)
            if ($isGuru) {
                $idGuruFilter = $idGuru;
            }
            // Pimpinan bisa lihat semua, jadi tidak di-filter
        }

        // Jika guru, daftar kelas yang diajar/diampu
        $kelasOptions = [];
        if ($isGuru) {
            // Kelas yang diajar
            $kelasDiajar = $this->db->table('jadwal_guru')
                ->select('id_kelas')
                ->where('id_guru', $idGuru)
                ->where('id_tahun', $tahunAktif['id'])
                ->where('status_jadwal', 'Aktif')
                ->groupBy('id_kelas')
                ->get()
                ->getResultArray();
            $kelasIds = array_column($kelasDiajar, 'id_kelas');
            if (!empty($kelasIds)) {
                $kelasOptions = $this->kelasModel->whereIn('id', $kelasIds)->where('deleted_at IS NULL')->findAll();
            }
        } elseif ($idGuruFilter) {
            // Untuk admin/operator/pimpinan yang memilih guru tertentu
            $kelasDiajar = $this->db->table('jadwal_guru')
                ->select('id_kelas')
                ->where('id_guru', $idGuruFilter)
                ->where('id_tahun', $tahunAktif['id'])
                ->where('status_jadwal', 'Aktif')
                ->groupBy('id_kelas')
                ->get()
                ->getResultArray();
            $kelasIds = array_column($kelasDiajar, 'id_kelas');
            if (!empty($kelasIds)) {
                $kelasOptions = $this->kelasModel->whereIn('id', $kelasIds)->where('deleted_at IS NULL')->findAll();
            }
        } else {
            // Jika belum pilih guru, tampilkan semua kelas
            $kelasOptions = $this->kelasModel->where('deleted_at IS NULL')->findAll();
        }

        // Ambil data jurnal
        $jurnalList = $this->presensiMengajarService->getJurnalLaporan(
            $idGuruFilter,
            $idKelasFilter,
            $tanggalAwal,
            $tanggalAkhir
        );

        $guruList = $this->guruModel->where('deleted_at IS NULL')->findAll();

        $data = [
            'title' => 'Laporan Jurnal Mengajar',
            'jurnalList' => $jurnalList,
            'guruList' => $guruList,
            'kelasOptions' => $kelasOptions,
            'selectedGuru' => $idGuruFilter,
            'selectedKelas' => $idKelasFilter,
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'tahunAktif' => $tahunAktif,
            'role' => $role,
            'isGuru' => $isGuru
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $jurnalList]);
        }

        return view('presensi_mengajar_laporan', $data);
    }
}
