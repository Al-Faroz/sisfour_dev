<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Presensi Mengajar (Jurnal)</h5>
        <small class="text-muted">Jadwal hari ini: <?= esc($hari ?? date('l')) ?></small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <?php if (empty($jadwalList ?? [])): ?>
            <div class="alert alert-info">
                <i class="bx bx-info-circle me-2"></i> Tidak ada jadwal mengajar untuk hari ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Guru</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th>Jam</th>
                            <th>Sesi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($jadwalList ?? []) as $key => $j): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= esc($j['nama_guru'] ?? '-') ?></td>
                                <td><span class="badge bg-label-primary"><?= esc($j['nama_kelas'] ?? '-') ?></span></td>
                                <td><?= esc($j['nama_mapel'] ?? '-') ?></td>
                                <td><?= esc($j['jam_mulai'] ?? '-') ?> - <?= esc($j['jam_selesai'] ?? '-') ?></td>
                                <td>
                                    <?php
                                        $badgeClass = 'bg-label-secondary';
                            if ($j['sesi'] == 'Sesi Awal') {
                                $badgeClass = 'bg-label-success';
                            } elseif ($j['sesi'] == 'Sesi Akhir') {
                                $badgeClass = 'bg-label-info';
                            } elseif ($j['sesi'] == 'Non Sesi') {
                                $badgeClass = 'bg-label-warning';
                            }
                            ?>
                                    <span class="badge <?= $badgeClass ?>"><?= esc($j['sesi']) ?></span>
                                </td>
                                <td>
                                    <?php if (isset($canInput) && $canInput): ?>
                                        <a href="<?= base_url('presensi/mengajar/input/' . $j['id']) ?>" class="btn btn-sm btn-primary">
                                            <i class="bx bx-book"></i> Input Jurnal
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Readonly</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>