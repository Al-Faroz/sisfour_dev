<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 mb-4">
        <div class="card bg-primary text-white shadow-none">
            <div class="card-body">
                <h4 class="card-title text-white mb-2">Selamat Datang, <?= session()->get('username') ?>! 👋</h4>
                <p class="mb-0">Anda login sebagai <strong><?= strtoupper($role ?? session()->get('role')) ?></strong>.</p>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Informasi Sistem</h5>
                <ul class="list-unstyled">
                    <li><i class="bx bx-check-circle text-success me-2"></i> Username: <strong><?= session()->get('username') ?></strong></li>
                    <li><i class="bx bx-check-circle text-success me-2"></i> Role: <strong><?= strtoupper($role ?? session()->get('role')) ?></strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>