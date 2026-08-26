<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 mb-4">
        <div class="card bg-primary text-white shadow-none">
            <div class="card-body">
                <h4 class="card-title text-white mb-2">Selamat Datang, <?= esc($nama_user ?? session()->get('username')) ?>! 👋</h4>
                <p class="mb-0">Anda login sebagai <strong>Guru</strong>.</p>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Jadwal Hari Ini</h5>
                <p class="text-muted">Jadwal mengajar akan ditampilkan di sini.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>