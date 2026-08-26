<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between gap-2">
        <h5 class="mb-0">Data Pegawai</h5>
        <div class="d-flex gap-2">
            <a href="<?= base_url('master/pegawai/template') ?>" class="btn btn-outline-primary btn-sm"><i class="bx bx-download"></i> Template</a>
            <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalImport"><i class="bx bx-upload"></i> Import</button>
            <a href="<?= base_url('master/pegawai/export') ?>" class="btn btn-outline-secondary btn-sm"><i class="bx bx-file"></i> Export</a>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bx bx-plus"></i> Tambah</button>
        </div>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>
        <table class="table table-bordered datatable">
            <thead><tr><th>No</th><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!empty($pegawai)): foreach ($pegawai as $k => $p): ?>
            <tr>
                <td><?= $k + 1 ?></td>
                <td><strong><?= esc($p['nip']) ?></strong></td>
                <td><?= esc($p['nama']) ?></td>
                <td><?= esc($p['jabatan']) ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $p['id'] ?>"><i class="bx bx-edit"></i></button>
                    <a href="<?= base_url('master/pegawai/delete/' . $p['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin?')"><i class="bx bx-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah & Edit (sederhana) -->
<div class="modal fade" id="modalTambah" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/pegawai/create') ?>" method="POST">
<?= csrf_field() ?>
<div class="modal-header"><h5>Tambah Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2"><label>NIP</label><input type="text" name="nip" class="form-control" required></div>
    <div class="mb-2"><label>Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
    <div class="mb-2"><label>Jabatan</label><input type="text" name="jabatan" class="form-control" required></div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
</form></div></div></div>

<?php if (!empty($pegawai)): foreach ($pegawai as $p): ?>
<div class="modal fade" id="modalEdit<?= $p['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/pegawai/update/' . $p['id']) ?>" method="POST">
<?= csrf_field() ?>
<input type="hidden" name="_method" value="PUT">
<div class="modal-header"><h5>Edit Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2"><label>NIP</label><input type="text" name="nip" value="<?= esc($p['nip']) ?>" class="form-control" required></div>
    <div class="mb-2"><label>Nama</label><input type="text" name="nama" value="<?= esc($p['nama']) ?>" class="form-control" required></div>
    <div class="mb-2"><label>Jabatan</label><input type="text" name="jabatan" value="<?= esc($p['jabatan']) ?>" class="form-control" required></div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
</form></div></div></div>
<?php endforeach; endif; ?>

<!-- Modal Import -->
<div class="modal fade" id="modalImport" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/pegawai/import') ?>" method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="modal-header"><h5>Import Pegawai</h5></div>
<div class="modal-body">
    <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls" required>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-success">Upload</button></div>
</form></div></div></div>
<?= $this->endSection() ?>