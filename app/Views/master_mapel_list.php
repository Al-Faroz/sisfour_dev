<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h5>Mata Pelajaran</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bx bx-plus"></i> Tambah</button>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>
        <table class="table table-bordered datatable">
            <thead><tr><th>No</th><th>Kode</th><th>Nama Mapel</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!empty($mapel)): foreach ($mapel as $k => $m): ?>
            <tr>
                <td><?= $k + 1 ?></td>
                <td><span class="badge bg-label-primary"><?= esc($m['kode_mapel']) ?></span></td>
                <td><?= esc($m['nama_mapel']) ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $m['id'] ?>"><i class="bx bx-edit"></i></button>
                    <a href="<?= base_url('master/mapel/delete/' . $m['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus mapel ini?')"><i class="bx bx-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/mapel/create') ?>" method="POST">
<?= csrf_field() ?>
<div class="modal-header"><h5>Tambah Mapel</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2"><label>Kode Mapel</label><input type="text" name="kode_mapel" class="form-control" required placeholder="MTK"></div>
    <div class="mb-2"><label>Nama Mapel</label><input type="text" name="nama_mapel" class="form-control" required placeholder="Matematika"></div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
</form></div></div></div>

<!-- Modal Edit -->
<?php if (!empty($mapel)): foreach ($mapel as $m): ?>
<div class="modal fade" id="modalEdit<?= $m['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form action="<?= base_url('master/mapel/update/' . $m['id']) ?>" method="POST">
<?= csrf_field() ?>
<input type="hidden" name="_method" value="PUT">
<div class="modal-header"><h5>Edit Mapel</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2"><label>Kode Mapel</label><input type="text" name="kode_mapel" value="<?= esc($m['kode_mapel']) ?>" class="form-control" required></div>
    <div class="mb-2"><label>Nama Mapel</label><input type="text" name="nama_mapel" value="<?= esc($m['nama_mapel']) ?>" class="form-control" required></div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
</form></div></div></div>
<?php endforeach; endif; ?>
<?= $this->endSection() ?>