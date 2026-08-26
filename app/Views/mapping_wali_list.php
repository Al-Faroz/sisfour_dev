<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h5 class="mb-0">Mapping Wali Kelas</h5>
            <small class="text-muted">Tahun Ajaran Aktif: <strong><?= esc($tahunAktif['nama_tahun'] ?? 'Belum ada') ?></strong></small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAssignWali">
                <i class="bx bx-plus me-1"></i> Assign Wali Kelas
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
                        <th>Kelas</th>
                        <th>NIP Guru</th>
                        <th>Nama Wali Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($mappingList)): ?>
                        <?php foreach ($mappingList as $key => $m): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><span class="badge bg-label-primary"><?= esc($m['nama_kelas']) ?></span></td>
                                <td><?= esc($m['nip']) ?></td>
                                <td><strong><?= esc($m['nama_guru']) ?></strong></td>
                                <td><?= esc($m['nama_tahun']) ?></td>
                                <td>
                                    <a href="<?= base_url('master/wali-kelas/delete/' . $m['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus mapping wali kelas ini?')">
                                        <i class="bx bx-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Assign Wali Kelas -->
<div class="modal fade" id="modalAssignWali" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/wali-kelas/assign') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Assign Wali Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Kelas <span class="text-danger">*</span></label>
                        <select name="id_kelas" class="form-select" required>
                            <option value="">Pilih Kelas (Belum punya wali)</option>
                            <?php if (!empty($kelasAvailable)): ?>
                                <?php foreach ($kelasAvailable as $ka): ?>
                                    <option value="<?= $ka['id'] ?>"><?= $ka['nama_kelas'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="text-muted">Kelas yang sudah memiliki wali otomatis disembunyikan dari pilihan.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Guru <span class="text-danger">*</span></label>
                        <select name="id_guru" class="form-select" required>
                            <option value="">Pilih Guru (Belum jadi wali)</option>
                            <?php if (!empty($guruAvailable)): ?>
                                <?php foreach ($guruAvailable as $ga): ?>
                                    <option value="<?= $ga['id'] ?>"><?= $ga['nama'] ?> (<?= $ga['nip'] ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="text-muted">Guru yang sudah menjadi wali di kelas lain otomatis disembunyikan.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Mapping</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>