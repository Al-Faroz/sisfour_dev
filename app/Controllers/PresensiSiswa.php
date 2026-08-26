<?php

namespace App\Controllers;

use App\Models\AnggotaKelasModel;
use App\Models\JadwalGuruModel;
use App\Models\KelasModel;
use App\Models\TahunAjaranModel;
use App\Services\GeofencingService;
use App\Services\PresensiService;

class PresensiSiswa extends BaseController
{
    protected PresensiService $presensiService;
    protected JadwalGuruModel $jadwalGuruModel;
    protected KelasModel $kelasModel;
    protected TahunAjaranModel $tahunAjaranModel;
    protected AnggotaKelasModel $anggotaKelasModel;
    protected $db;

    public function __construct()
    {
        $this->presensiService = new PresensiService();
        $this->jadwalGuruModel = new JadwalGuruModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->anggotaKelasModel = new AnggotaKelasModel();
        $this->db = \Config\Database::connect();
    }

    // Tambahkan di PresensiSiswa.php

    public function index()
    {
        $role = session()->get('role');
        $idGuru = (int) session()->get('id_guru');
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();

        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        // Hak akses
        if (in_array($role, ['admin', 'operator'])) {
            $kelasList = $this->kelasModel->where('deleted_at IS NULL')->findAll();
            $canInput = true;
        } elseif ($role === 'pimpinan') {
            $kelasList = $this->kelasModel->where('deleted_at IS NULL')->findAll();
            $canInput = false;
        } elseif ($role === 'guru') {
            // Cek apakah wali kelas
            $isWali = $this->db->table('mapping_wali_kelas')
                ->where('id_guru', $idGuru)
                ->where('id_tahun', $tahunAktif['id'])
                ->where('deleted_at IS NULL')
                ->countAllResults() > 0;

            if ($isWali) {
                // Wali kelas: tampilkan kelas diampu
                $kelasIds = $this->db->table('mapping_wali_kelas')
                    ->select('id_kelas')
                    ->where('id_guru', $idGuru)
                    ->where('id_tahun', $tahunAktif['id'])
                    ->where('deleted_at IS NULL')
                    ->get()
                    ->getResultArray();
                $ids = array_column($kelasIds, 'id_kelas');
                $kelasList = $this->kelasModel->whereIn('id', $ids)->where('deleted_at IS NULL')->findAll();
                $canInput = true;
            } else {
                // Guru non-wali: tampilkan kelas terjadwal hari ini (kecuali Non Sesi)
                $hari = date('l');
                $hariIndo = $this->convertDayToIndo($hari);
                $jadwal = $this->db->table('jadwal_guru')
                    ->select('id_kelas')
                    ->where('id_guru', $idGuru)
                    ->where('hari', $hariIndo)
                    ->where('id_tahun', $tahunAktif['id'])
                    ->where('status_jadwal', 'Aktif')
                    ->where('sesi !=', 'Non Sesi')
                    ->groupBy('id_kelas')
                    ->get()
                    ->getResultArray();
                $ids = array_column($jadwal, 'id_kelas');
                $kelasList = $this->kelasModel->whereIn('id', $ids)->where('deleted_at IS NULL')->findAll();
                $canInput = !empty($kelasList);
            }
        } else {
            // BK, siswa, dll tidak punya akses
            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        $data = [
            'title' => 'Presensi Siswa',
            'kelasList' => $kelasList ?? [],
            'canInput' => $canInput ?? false,
            'role' => $role
        ];

        return view('presensi_siswa_index', $data);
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

    public function input(int $idKelas)
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $kelas = $this->kelasModel->find($idKelas);
        if (!$kelas) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        $tanggal = $this->request->getGet('tanggal') ?? date('Y-m-d');
        $sesi = $this->request->getGet('sesi') ?? 'Sesi Awal';

        // 🔥 Validasi: Sesi hanya boleh 'Sesi Awal' atau 'Sesi Akhir'
        if (!in_array($sesi, ['Sesi Awal', 'Sesi Akhir'])) {
            $sesi = 'Sesi Awal';
        }

        $siswaList = $this->anggotaKelasModel->getSiswaByKelas($idKelas, $tahunAktif['id']);
        $presensiExisting = $this->presensiService->getPresensiByKelasTanggal($idKelas, $tanggal, $sesi);

        $presensiMap = [];
        foreach ($presensiExisting as $p) {
            $presensiMap[$p['id_siswa']] = $p;
        }

        $data = [
            'title' => 'Input Presensi Siswa',
            'kelas' => $kelas,
            'tanggal' => $tanggal,
            'sesi' => $sesi,
            'siswaList' => $siswaList,
            'presensiMap' => $presensiMap,
            'tahunAktif' => $tahunAktif
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $data]);
        }

        return view('presensi_siswa_input', $data);
    }

    public function save()
    {
        $rules = [
            'id_siswa' => 'required|numeric',
            'id_kelas' => 'required|numeric',
            'tanggal' => 'required|valid_date',
            'sesi' => 'required|in_list[Sesi Awal,Sesi Akhir]',
            'status' => 'required|in_list[Hadir,Sakit,Izin,Alpha]',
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

        $idSiswa = (int) $this->request->getPost('id_siswa');
        $idKelas = (int) $this->request->getPost('id_kelas');
        $tanggal = $this->request->getPost('tanggal');
        $sesi = $this->request->getPost('sesi');
        $status = $this->request->getPost('status');

        $idGuru = (int) session()->get('id_guru');
        $role = session()->get('role');

        // 🔥 CEK HAK AKSES
        $isWali = $this->isWaliKelas($idGuru, $idKelas);
        $isAdminOrOperator = in_array($role, ['admin', 'operator']);

        if (!$isAdminOrOperator && !$isWali) {
            // Cek jadwal guru (hanya Sesi Awal/Akhir, NON SESI DITOLAK)
            $cek = $this->presensiService->canInputPresensi($idGuru, $idKelas, $tanggal, $sesi);
            if (!$cek['allowed']) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => $cek['message']
                ])->setStatusCode(403);
            }

            // 🔥 GEOFENCING: Hanya untuk guru mapel biasa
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
                        'message' => 'Anda berada di luar radius sekolah. Presensi hanya bisa dilakukan di dalam radius ' . $this->getRadius() . ' meter.'
                    ])->setStatusCode(403);
                }
            }
        }

        // 🔥 SIMPAN
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Tidak ada tahun ajaran aktif.'
            ])->setStatusCode(400);
        }

        $data = [
            'id_siswa' => $idSiswa,
            'id_kelas' => $idKelas,
            'id_tahun' => $tahunAktif['id'],
            'tanggal' => $tanggal,
            'sesi' => $sesi,
            'status' => $status,
            'id_guru_input' => $idGuru
        ];

        $result = $this->presensiService->savePresensi($data);

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON($result);
        }

        return redirect()->back()->with($result['status'] ? 'message' : 'error', $result['message']);
    }

    /**
     * 🔥 REVISI PRESENSI
     * HANYA: Wali Kelas, Admin, Operator
     * GURU TIDAK BISA REVISI
     */
    public function revisi(int $idPresensi)
    {
        $role = session()->get('role');
        $idGuru = (int) session()->get('id_guru');

        // 🔥 Cek hak revisi
        if (!in_array($role, ['admin', 'operator'])) {
            // Cek apakah user adalah wali kelas dari kelas ini
            $presensi = $this->presensiService->getPresensiModel()->find($idPresensi);
            if (!$presensi) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Data presensi tidak ditemukan.'
                ])->setStatusCode(404);
            }
            if (!$this->isWaliKelas($idGuru, $presensi['id_kelas'])) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki izin untuk merevisi presensi ini. Hanya Wali Kelas, Admin, atau Operator yang bisa merevisi.'
                ])->setStatusCode(403);
            }
        }

        $statusBaru = $this->request->getPost('status');
        if (!in_array($statusBaru, ['Hadir', 'Sakit', 'Izin', 'Alpha'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Status tidak valid.'
            ])->setStatusCode(400);
        }

        $result = $this->presensiService->revisiPresensi($idPresensi, $statusBaru, (int) session()->get('id_user'));

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON($result);
        }

        return redirect()->back()->with($result['status'] ? 'message' : 'error', $result['message']);
    }

    /**
     * 🔥 EWS RADAR
     * Akses: Admin, Operator, Pimpinan, BK, Wali Kelas
     * Guru (non wali) TIDAK punya akses
     */
    public function ews()
    {
        $role = session()->get('role');
        $idGuru = (int) session()->get('id_guru');
        $idKelas = $this->request->getGet('kelas_id') ? (int) $this->request->getGet('kelas_id') : null;

        $ewsData = []; // default kosong

        // 🔥 Cek akses EWS
        $allowedRoles = ['admin', 'operator', 'pimpinan', 'bk'];
        if (!in_array($role, $allowedRoles)) {
            // Untuk role 'guru', cek apakah dia wali kelas
            if ($role !== 'guru') {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses ke EWS Radar.');
            }
            // Guru hanya bisa lihat jika dia wali kelas

            $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
            if ($tahunAktif) {
                $ewsData = $this->presensiService->getEWSRadar($idKelas, $idGuru, $role);
            }

            $isWali = $this->db->table('mapping_wali_kelas')
                ->where('id_guru', $idGuru)
                ->where('id_tahun', $tahunAktif['id'])
                ->where('deleted_at IS NULL')
                ->countAllResults();
            if ($isWali == 0) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses ke EWS Radar. Hanya Wali Kelas yang bisa melihat EWS.');
            }
        }

        // 🔥 Untuk role 'guru' (yang sudah lolos cek wali), filter kelas yang diampu
        $idGuruFilter = ($role === 'guru') ? $idGuru : null;

        $data = [
                'title' => 'EWS Radar Presensi',
                'ewsData' => $ewsData, // <-- PASTIKAN ADA
                'kelasList' => $this->kelasModel->where('deleted_at IS NULL')->findAll(),
                'selectedKelas' => $idKelas
            ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $ewsData]);
        }

        return view('presensi_siswa_ews', $data);
    }

    public function rekap(int $idSiswa)
    {
        $bulan = $this->request->getGet('bulan') ?? date('m');
        $tahun = $this->request->getGet('tahun') ?? date('Y');

        $rekap = $this->presensiService->getRekapPresensiSiswa($idSiswa, $bulan, (int) $tahun);

        $data = [
            'title' => 'Rekap Presensi Siswa',
            'id_siswa' => $idSiswa,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'rekap' => $rekap
        ];

        if ($this->request->getGet('format') === 'json') {
            return $this->response->setJSON(['status' => 'success', 'data' => $rekap]);
        }

        return view('presensi_siswa_rekap', $data);
    }

    private function isWaliKelas(int $idGuru, int $idKelas): bool
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return false;
        }

        $wali = $this->db->table('mapping_wali_kelas')
            ->where('id_guru', $idGuru)
            ->where('id_kelas', $idKelas)
            ->where('id_tahun', $tahunAktif['id'])
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        return $wali !== null;
    }

    private function getRadius(): float
    {
        $setting = $this->db->table('setting_sistem')
            ->where('setting_key', 'radius_geofencing')
            ->get()
            ->getRowArray();
        return (float) ($setting['setting_value'] ?? 500);
    }
}
