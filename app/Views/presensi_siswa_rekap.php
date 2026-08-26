<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Rekap Presensi Siswa</h5>
        <small class="text-muted">Bulan: <?= date('F Y', strtotime($tahun . '-' . $bulan . '-01')) ?></small>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= $rekap['Hadir'] ?? 0 ?></h4>
                        <small>Hadir</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h4><?= $rekap['Sakit'] ?? 0 ?></h4>
                        <small>Sakit</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= $rekap['Izin'] ?? 0 ?></h4>
                        <small>Izin</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h4><?= $rekap['Alpha'] ?? 0 ?></h4>
                        <small>Alpha</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <h6>Detail Presensi (Sesi Awal)</h6>
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Sesi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rekap['data'])): ?>
                            <?php foreach ($rekap['data'] as $p): ?>
                                <tr>
                                    <td><?= date('d-m-Y', strtotime($p['tanggal'])) ?></td>
                                    <td><?= esc($p['sesi']) ?></td>
                                    <td>
                                        <?php
                                            $badgeColor = 'secondary';
                                if ($p['status'] == 'Hadir') {
                                    $badgeColor = 'success';
                                } elseif ($p['status'] == 'Sakit') {
                                    $badgeColor = 'warning';
                                } elseif ($p['status'] == 'Izin') {
                                    $badgeColor = 'info';
                                } elseif ($p['status'] == 'Alpha') {
                                    $badgeColor = 'danger';
                                }
                                ?>
                                        <span class="badge bg-<?= $badgeColor ?>"><?= esc($p['status']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data presensi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>