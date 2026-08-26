<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h5>Tahun Ajaran</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bx bx-plus"></i> Tambah</button>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>
        <table class="table table-bordered datatable">
            <thead><tr><th>No</th><th>Nama Tahun</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!empty($tahun_ajaran)): foreach ($tahun_ajaran as $k => $t): ?>
            <tr>
                <td><?= $k + 1 ?></td>
                <td><?= esc($t['nama_tahun']) ?></td>
                <td>
                    <?php if ($t['status_aktif'] == 1): ?>
                        <span class="badge bg-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Tidak Aktif</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($t['status_aktif'] == 0): ?>
                        <a href="<?= base_url('master/tahun/aktifkan/' . $t['id']) ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Aktifkan tahun ajaran ini?')"><i class="bx bx-check"></i> Aktifkan</a>
                    <?php endif; ?>
                    <a href="<?= base_url('master/tahun/delete/' . $t['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bx bx-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/tahun/create') ?>" method="POST">
<?= csrf_field() ?>
<div class="modal-header"><h5>Tambah Tahun Ajaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2"><label>Nama Tahun</label><input type="text" name="nama_tahun" class="form-control" required placeholder="2025/2026 Ganjil"></div>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="status_aktif" value="1" id="statusAktif">
        <label class="form-check-label" for="statusAktif">Aktifkan langsung?</label>
    </div>
    <small class="text-muted">Hanya 1 tahun ajaran boleh aktif.</small>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
</form></div></div></div>
<?= $this->endSection() ?>