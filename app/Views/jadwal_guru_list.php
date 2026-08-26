<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h5 class="mb-0">Jadwal Guru & Mengajar</h5>
            <small class="text-muted">Tahun Ajaran Aktif: <strong><?= esc($tahunAktif['nama_tahun'] ?? 'Belum ada') ?></strong></small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('master/jadwal/template') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bx bx-download me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportJadwal">
                <i class="bx bx-upload me-1"></i> Import Jadwal
            </button>
        </div>
    </div>

    <div class="card-body">
        <?= $this->include('_flash') ?>

        <div class="table-responsive text-nowrap">
            <table class="table table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Sesi Presensi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($jadwal)): ?>
                        <?php foreach ($jadwal as $key => $j): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><strong><?= esc($j['hari']) ?></strong></td>
                                <td><?= esc($j['jam_mulai']) ?> - <?= esc($j['jam_selesai']) ?></td>
                                <td><span class="badge bg-label-primary"><?= esc($j['nama_kelas'] ?? '-') ?></span></td>
                                <td><?= esc($j['nama_mapel'] ?? '-') ?></td>
                                <td><?= esc($j['nama_nama_guru'] ?? '-') ?> <small class="text-muted">(<?= esc($j['nip']) ?>)</small></td>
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
                                <td><span class="badge bg-label-success"><?= esc($j['status_jadwal']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Import Excel Jadwal Guru -->
<div class="modal fade" id="modalImportJadwal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/jadwal/import') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Import Jadwal Guru via Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih File Excel (.xlsx / .xls) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="file_excel" accept=".xlsx, .xls" required />
                        <small class="text-muted mt-2 d-block">
                            Gunakan tombol <strong>Template Excel</strong> untuk format yang benar. Sistem akan memvalidasi bentrok overlap jam guru & kelas secara otomatis. Jika ada bentrok, import akan dibatalkan total.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Upload & Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>