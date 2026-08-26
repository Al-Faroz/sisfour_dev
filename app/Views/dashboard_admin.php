<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 mb-4">
        <div class="card bg-primary text-white shadow-none">
            <div class="card-body">
                <h4 class="card-title text-white mb-2">Selamat Datang, <?= session()->get('username') ?>! 👋</h4>
                <p class="mb-0">Anda login sebagai <strong>Administrator</strong>.</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4 col-6 mb-4">
        <div class="card">
            <div class="card-body">
                <span class="d-block mb-1 text-muted fw-semibold">Total Siswa Aktif</span>
                <h3 class="card-title text-nowrap mb-2"><?= number_format($totalSiswa ?? 0) ?></h3>
                <small class="text-success fw-semibold"><i class="bx bx-user"></i> Terdaftar</small>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6 mb-4">
        <div class="card">
            <div class="card-body">
                <span class="d-block mb-1 text-muted fw-semibold">Total Guru</span>
                <h3 class="card-title text-nowrap mb-2"><?= number_format($totalGuru ?? 0) ?></h3>
                <small class="text-primary fw-semibold"><i class="bx bx-briefcase"></i> Pengajar aktif</small>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6 mb-4">
        <div class="card">
            <div class="card-body">
                <span class="d-block mb-1 text-muted fw-semibold">Total Kelas</span>
                <h3 class="card-title text-nowrap mb-2"><?= number_format($totalKelas ?? 0) ?></h3>
                <small class="text-info fw-semibold"><i class="bx bx-chalkboard"></i> Rombel aktif</small>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>