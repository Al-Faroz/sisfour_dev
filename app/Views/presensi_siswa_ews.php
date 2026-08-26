<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">EWS Radar Presensi</h5>
        <small class="text-muted">Siswa dengan ≥3 Alpha dalam 14 hari terakhir (HANYA dari Sesi Awal)</small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form method="GET" action="<?= base_url('presensi/siswa/ews') ?>" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Filter Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    <?php if (!empty($kelasList ?? [])): ?>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= (isset($selectedKelas) && $selectedKelas == $k['id']) ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>

        <?php if (empty($ewsData ?? [])): ?>
            <div class="alert alert-success">
                <i class="bx bx-check-circle me-2"></i> Tidak ada siswa yang masuk radar EWS (Alpha ≥3 dalam 14 hari dari Sesi Awal).
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>JK</th>
                            <th>Total Alpha</th>
                            <th>Periode</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ewsData as $key => $item): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= esc($item['siswa']['nisn']) ?></td>
                                <td><strong><?= esc($item['siswa']['nama']) ?></strong></td>
                                <td><span class="badge bg-label-primary"><?= esc($item['siswa']['nama_kelas']) ?></span></td>
                                <td><?= esc($item['siswa']['jenis_kelamin']) ?></td>
                                <td>
                                    <span class="badge bg-danger"><?= $item['total_alpha'] ?></span>
                                </td>
                                <td><?= $item['periode'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>