<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Presensi Siswa</h5>
        <small class="text-muted">Pilih kelas untuk input presensi</small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <?php if (empty($kelasList ?? [])): ?>
            <div class="alert alert-warning">
                <i class="bx bx-info-circle me-2"></i> Tidak ada kelas yang dapat Anda akses untuk presensi.
                <?php if (isset($role) && $role == 'guru'): ?>
                    <br><small>Pastikan Anda memiliki jadwal mengajar hari ini (selain Non Sesi).</small>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kelas</th>
                            <th>Tingkat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kelasList as $key => $k): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><strong><?= esc($k['nama_kelas']) ?></strong></td>
                                <td><?= esc($k['tingkat']) ?></td>
                                <td>
                                    <?php if (isset($canInput) && $canInput): ?>
                                        <a href="<?= base_url('presensi/siswa/input/' . $k['id']) ?>" class="btn btn-sm btn-primary">
                                            <i class="bx bx-check"></i> Sesi Awal
                                        </a>
                                        <a href="<?= base_url('presensi/siswa/input/' . $k['id'] . '?sesi=Sesi Akhir') ?>" class="btn btn-sm btn-outline-info">
                                            Sesi Akhir
                                        </a>

                                        <!-- 🔥 TOMBOL REVISI HANYA UNTUK ADMIN, OPERATOR, WALI KELAS -->
                                        <?php if (in_array($role, ['admin', 'operator']) || (isset($isWali) && $isWali)): ?>
                                            <a href="<?= base_url('presensi/siswa/revisi/' . $k['id']) ?>" class="btn btn-sm btn-outline-warning">
                                                <i class="bx bx-edit"></i> Revisi
                                            </a>
                                        <?php endif; ?>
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