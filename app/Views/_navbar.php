<?php
// Ambil foto dari session atau database
$fotoProfile = 'assets/img/avatars/1.png'; // default
$idGuru = session()->get('id_guru');
$idSiswa = session()->get('id_siswa');

if ($idGuru) {
    $db = \Config\Database::connect();
    $guru = $db->table('guru')->select('foto')->where('id', $idGuru)->get()->getRowArray();
    if ($guru && !empty($guru['foto']) && file_exists(FCPATH . $guru['foto'])) {
        $fotoProfile = $guru['foto'];
    }
} elseif ($idSiswa) {
    $db = \Config\Database::connect();
    $siswa = $db->table('siswa')->select('foto')->where('id', $idSiswa)->get()->getRowArray();
    if ($siswa && !empty($siswa['foto']) && file_exists(FCPATH . $siswa['foto'])) {
        $fotoProfile = $siswa['foto'];
    }
}
?>

<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
    <!-- ... kode lainnya ... -->
    <ul class="navbar-nav flex-row align-items-center ms-auto">
        <li class="nav-item navbar-dropdown dropdown-user dropdown">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                <div class="avatar avatar-online">
                    <img src="<?= base_url($fotoProfile) ?>" alt="Foto Profil" class="w-px-40 h-auto rounded-circle" />
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="#">
                        <span class="fw-semibold d-block"><?= esc(session()->get('username')) ?></span>
                        <small class="text-muted text-uppercase"><?= esc(session()->get('role')) ?></small>
                    </a>
                </li>
                <li><div class="dropdown-divider"></div></li>
                <li>
                    <a class="dropdown-item text-danger" href="<?= base_url('auth/logout') ?>">
                        <i class="bx bx-power-off me-2"></i>
                        <span class="align-middle">Log Out</span>
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</nav>