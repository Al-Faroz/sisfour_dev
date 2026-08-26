<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ====================================================================
// ROOT — Redirect ke login
// ====================================================================
$routes->get('/', 'Auth::login');

// ====================================================================
// 1. AUTENTIKASI WEB (Tanpa Auth Filter)
// ====================================================================
$routes->match(['get', 'post'], 'auth/login', 'Auth::login');
$routes->get('auth/logout', 'Auth::logout');

// ====================================================================
// 2. AUTENTIKASI API (JWT) — untuk Mobile (Cordova)
// ====================================================================
$routes->post('api/auth/login', 'Auth::apiLogin');
$routes->post('api/auth/logout', 'Auth::apiLogout');
$routes->get('api/auth/me', 'Auth::apiMe', ['filter' => 'auth:api']);

// ====================================================================
// 3. VERIFIKASI KARTU PUBLIK (Tanpa Auth)
// ====================================================================
$routes->get('kartu/verify/(:segment)', 'KartuPelajar::verify/$1');

// ====================================================================
// 4. GRUP ROUTES DENGAN FILTER AUTHENTICATION (Web + API)
// ====================================================================
$routes->group('', ['filter' => 'auth'], function ($routes) {

    // ================================================================
    // 4.1 DASHBOARD
    // ================================================================
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('dashboard/data', 'Dashboard::data');

    // ================================================================
    // 4.2 MASTER DATA (54 route)
    // ================================================================
    $routes->group('master', function ($routes) {
        // ---------- GURU (8 route) ----------
        $routes->get('guru', 'MasterGuru::index');
        $routes->get('guru/template', 'MasterGuru::downloadTemplate');
        $routes->post('guru/create', 'MasterGuru::create');
        $routes->post('guru/import', 'MasterGuru::import');
        $routes->get('guru/export', 'MasterGuru::export');
        $routes->put('guru/update/(:segment)', 'MasterGuru::update/$1');
        $routes->delete('guru/delete/(:segment)', 'MasterGuru::delete/$1');
        $routes->get('guru/json', 'MasterGuru::index');

        // ---------- PEGAWAI (8 route) ----------
        $routes->get('pegawai', 'MasterPegawai::index');
        $routes->get('pegawai/template', 'MasterPegawai::downloadTemplate');
        $routes->post('pegawai/create', 'MasterPegawai::create');
        $routes->post('pegawai/import', 'MasterPegawai::import');
        $routes->get('pegawai/export', 'MasterPegawai::export');
        $routes->put('pegawai/update/(:segment)', 'MasterPegawai::update/$1');
        $routes->delete('pegawai/delete/(:segment)', 'MasterPegawai::delete/$1');
        $routes->get('pegawai/json', 'MasterPegawai::index');

        // ---------- SISWA (11 route) ----------
        $routes->get('siswa', 'MasterSiswa::index');
        $routes->get('siswa/template', 'MasterSiswa::downloadTemplate');
        $routes->post('siswa/create', 'MasterSiswa::create');
        $routes->post('siswa/import', 'MasterSiswa::import');
        $routes->get('siswa/export', 'MasterSiswa::export');
        $routes->put('siswa/update/(:segment)', 'MasterSiswa::update/$1');
        $routes->put('siswa/pindah-kelas/(:segment)', 'MasterSiswa::pindahKelas/$1'); // <-- TAMBAHKAN INI
        $routes->delete('siswa/delete/(:segment)', 'MasterSiswa::delete/$1');
        $routes->post('siswa/mutasi', 'MasterSiswa::mutasi');
        $routes->post('siswa/upload-foto/(:segment)', 'MasterSiswa::uploadFoto/$1');
        $routes->get('siswa/json', 'MasterSiswa::index');

        // ---------- KELAS (7 route) ----------
        $routes->get('kelas', 'MasterKelas::index');
        $routes->post('kelas/create', 'MasterKelas::create');
        $routes->put('kelas/update/(:segment)', 'MasterKelas::update/$1');
        $routes->post('kelas/naik/(:segment)', 'MasterKelas::naik/$1');
        $routes->post('kelas/lulus/(:segment)', 'MasterKelas::lulus/$1');
        $routes->delete('kelas/delete/(:segment)', 'MasterKelas::delete/$1');
        $routes->get('kelas/json', 'MasterKelas::index');

        // ---------- TAHUN AJARAN (6 route) ----------
        $routes->get('tahun', 'MasterTahunAjaran::index');
        $routes->post('tahun/create', 'MasterTahunAjaran::create');
        $routes->post('tahun/aktifkan/(:segment)', 'MasterTahunAjaran::aktifkan/$1');
        $routes->delete('tahun/delete/(:segment)', 'MasterTahunAjaran::delete/$1');
        $routes->get('tahun/json', 'MasterTahunAjaran::index');

        // ---------- MATA PELAJARAN (5 route) ----------
        $routes->get('mapel', 'MasterMapel::index');
        $routes->post('mapel/create', 'MasterMapel::create');
        $routes->put('mapel/update/(:segment)', 'MasterMapel::update/$1');
        $routes->delete('mapel/delete/(:segment)', 'MasterMapel::delete/$1');
        $routes->get('mapel/json', 'MasterMapel::index');

        // ---------- MAPPING WALI KELAS (4 route) ----------
        $routes->get('wali-kelas', 'MappingWaliKelas::index');
        $routes->post('wali-kelas/assign', 'MappingWaliKelas::assign');
        $routes->delete('wali-kelas/delete/(:segment)', 'MappingWaliKelas::delete/$1');
        $routes->get('wali-kelas/json', 'MappingWaliKelas::index');

        // ---------- JADWAL GURU (6 route) ----------
        $routes->get('jadwal', 'JadwalGuru::index');
        $routes->get('jadwal/template', 'JadwalGuru::downloadTemplate');
        $routes->post('jadwal/import', 'JadwalGuru::import');
        $routes->delete('jadwal/delete/(:segment)', 'JadwalGuru::delete/$1');
        $routes->get('jadwal/json', 'JadwalGuru::index');
    });

    // ================================================================
    // 4.3 PRESENSI (14 route)
    // ================================================================
    $routes->group('presensi', function ($routes) {
        // Presensi Siswa (7 route)
        $routes->get('siswa/input/(:segment)', 'PresensiSiswa::input/$1');
        $routes->post('siswa/save', 'PresensiSiswa::save');
        $routes->put('siswa/revisi/(:segment)', 'PresensiSiswa::revisi/$1');
        $routes->get('siswa/ews', 'PresensiSiswa::ews');
        $routes->get('siswa/rekap/(:segment)', 'PresensiSiswa::rekap/$1');
        $routes->get('siswa/input/(:segment)/json', 'PresensiSiswa::input/$1');
        $routes->get('siswa/ews/json', 'PresensiSiswa::ews');
        $routes->get('siswa/rekap/(:segment)/json', 'PresensiSiswa::rekap/$1');
        $routes->get('siswa', 'PresensiSiswa::index');

        $routes->get('siswa/revisi-kelas/(:segment)', 'PresensiSiswa::revisiKelas/$1');

        // Presensi Mengajar (6 route)
        $routes->get('mengajar/input/(:segment)', 'PresensiMengajar::input/$1');
        $routes->post('mengajar/save', 'PresensiMengajar::save');
        $routes->get('mengajar/laporan', 'PresensiMengajar::laporan');
        $routes->get('mengajar/input/(:segment)/json', 'PresensiMengajar::input/$1');
        $routes->get('mengajar/laporan/json', 'PresensiMengajar::laporan');
        $routes->get('mengajar', 'PresensiMengajar::index');

    });

    // ================================================================
    // 4.4 LAPORAN & EXPORT (8 route)
    // ================================================================
    $routes->group('laporan', function ($routes) {
        $routes->get('presensi/matrix', 'LaporanPresensi::matrix');
        $routes->get('presensi/export', 'LaporanPresensi::export');
        $routes->get('presensi/matrix/json', 'LaporanPresensi::matrix');
        $routes->get('presensi/export/json', 'LaporanPresensi::export');
        $routes->get('jurnal', 'LaporanJurnal::index');
        $routes->get('jurnal/export', 'LaporanJurnal::export');
        $routes->get('jurnal/json', 'LaporanJurnal::index');
        $routes->get('jurnal/export/json', 'LaporanJurnal::export');

        $routes->get('presensi/matrix', 'LaporanPresensi::matrix');
        $routes->get('presensi/export', 'LaporanPresensi::export');
        $routes->get('presensi/generate', 'LaporanPresensi::generate');

    });

    // ================================================================
    // 4.5 BK & PRESTASI (15 route)
    // ================================================================
    $routes->group('bk', function ($routes) {
        // Catatan Kasus (6 route)
        $routes->get('kasus', 'BKKasus::index');
        $routes->post('kasus/create', 'BKKasus::create');
        $routes->get('kasus/top', 'BKKasus::top');
        $routes->get('kasus/export', 'BKKasus::export');
        $routes->get('kasus/json', 'BKKasus::index');
        $routes->get('kasus/top/json', 'BKKasus::top');

        // Master Pelanggaran (5 route)
        $routes->get('pelanggaran', 'BKPelanggaran::index');
        $routes->post('pelanggaran/create', 'BKPelanggaran::create');
        $routes->put('pelanggaran/update/(:segment)', 'BKPelanggaran::update/$1');
        $routes->delete('pelanggaran/delete/(:segment)', 'BKPelanggaran::delete/$1');
        $routes->get('pelanggaran/json', 'BKPelanggaran::index');

        // Prestasi Siswa (4 route)
        $routes->get('prestasi', 'BKPrestasi::index');
        $routes->post('prestasi/create', 'BKPrestasi::create');
        $routes->get('prestasi/export', 'BKPrestasi::export');
        $routes->get('prestasi/json', 'BKPrestasi::index');
    });

    // ================================================================
    // 4.6 KARTU PELAJAR (12 route)
    // ================================================================
    $routes->group('kartu', function ($routes) {
        $routes->get('daftar', 'KartuPelajar::daftar');
        $routes->post('generate', 'KartuPelajar::generate');
        $routes->get('cetak/(:segment)', 'KartuPelajar::cetak/$1');
        $routes->get('preview/(:segment)', 'KartuPelajar::preview/$1');
        $routes->get('download/(:segment)', 'KartuPelajar::download/$1');
        $routes->post('reissue/(:segment)', 'KartuPelajar::reissue/$1');
        $routes->get('daftar/json', 'KartuPelajar::daftar');
        $routes->get('preview/(:segment)/json', 'KartuPelajar::preview/$1');
    });

    // ================================================================
    // 4.7 PROFILE (7 route)
    // ================================================================
    $routes->group('profile', function ($routes) {
        // Profile Guru (4 route)
        $routes->get('guru', 'ProfileGuru::index');
        $routes->put('guru/update', 'ProfileGuru::update');
        $routes->post('guru/upload-foto', 'ProfileGuru::uploadFoto');
        $routes->get('guru/json', 'ProfileGuru::index');

        // Profile Siswa (2 route)
        $routes->get('siswa', 'ProfileSiswa::index');
        $routes->get('siswa/json', 'ProfileSiswa::index');
    });

    // ================================================================
    // 4.8 SETTINGS (17 route)
    // ================================================================
    $routes->group('settings', function ($routes) {
        // Manajemen User (6 route)
        $routes->get('user', 'SettingsUser::index');
        $routes->post('user/create', 'SettingsUser::create');
        $routes->post('user/reset/(:segment)', 'SettingsUser::reset/$1');
        $routes->put('user/update/(:segment)', 'SettingsUser::update/$1');
        $routes->delete('user/delete/(:segment)', 'SettingsUser::delete/$1');
        $routes->get('user/json', 'SettingsUser::index');

        // Menu & Role (3 route)
        $routes->get('menu', 'SettingsMenu::index');
        $routes->put('menu/update', 'SettingsMenu::update');
        $routes->get('menu/json', 'SettingsMenu::index');

        // Setting Sistem (8 route)
        $routes->get('sistem', 'SettingsSistem::index');
        $routes->put('sistem/update', 'SettingsSistem::update');
        $routes->post('sistem/maintenance', 'SettingsSistem::maintenance');
        $routes->post('sistem/upload-branding', 'SettingsSistem::uploadBranding');
        $routes->post('sistem/upload-background-kta', 'SettingsSistem::uploadBackgroundKta');
        $routes->get('sistem/json', 'SettingsSistem::index');
    });

    // ================================================================
    // 4.9 BACKUP & LOG (7 route)
    // ================================================================
    $routes->get('backup', 'Backup::index');
    $routes->post('backup/generate', 'Backup::generate');
    $routes->get('backup/download/(:segment)', 'Backup::download/$1');
    $routes->delete('backup/delete/(:segment)', 'Backup::delete/$1');
    $routes->get('log/activity', 'LogActivity::index');
    $routes->get('log/activity/export', 'LogActivity::export');
    $routes->get('log/activity/json', 'LogActivity::index');
});

// ====================================================================
// 5. API ROUTES (Dengan Filter auth:api) — Untuk Mobile (19 route)
// ====================================================================
$routes->group('api', ['filter' => 'auth:api'], function ($routes) {
    $routes->get('dashboard/data', 'Dashboard::data');
    $routes->get('presensi/siswa/input/(:segment)', 'PresensiSiswa::input/$1');
    $routes->post('presensi/siswa/save', 'PresensiSiswa::save');
    $routes->get('presensi/siswa/ews', 'PresensiSiswa::ews');
    $routes->get('presensi/siswa/rekap/(:segment)', 'PresensiSiswa::rekap/$1');
    $routes->get('presensi/mengajar/input/(:segment)', 'PresensiMengajar::input/$1');
    $routes->post('presensi/mengajar/save', 'PresensiMengajar::save');
    $routes->get('presensi/mengajar/laporan', 'PresensiMengajar::laporan');
    $routes->get('laporan/presensi/matrix', 'LaporanPresensi::matrix');
    $routes->get('laporan/jurnal', 'LaporanJurnal::index');
    $routes->get('bk/kasus', 'BKKasus::index');
    $routes->post('bk/kasus/create', 'BKKasus::create');
    $routes->get('bk/kasus/top', 'BKKasus::top');
    $routes->get('bk/prestasi', 'BKPrestasi::index');
    $routes->post('bk/prestasi/create', 'BKPrestasi::create');
    $routes->get('kartu/preview/(:segment)', 'KartuPelajar::preview/$1');
    $routes->get('kartu/download/(:segment)', 'KartuPelajar::download/$1');
    $routes->get('profile/guru', 'ProfileGuru::index');
    $routes->get('profile/siswa', 'ProfileSiswa::index');
});

// ====================================================================
// 6. CATCH-ALL — 404 Not Found
// ====================================================================
$routes->set404Override(function () {
    return view('errors/html/error_404');
});
