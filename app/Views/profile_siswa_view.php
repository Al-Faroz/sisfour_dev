<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Profile Siswa</h5>
        <small class="text-muted">Data diri siswa (readonly)</small>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 text-center mb-3">
                <?php if (!empty($siswa['foto']) && file_exists(FCPATH . $siswa['foto'])): ?>
                    <img src="<?= base_url($siswa['foto']) ?>" alt="Foto Profil" style="width:150px; height:200px; object-fit:cover; border-radius:8px; border:1px solid #ddd;" />
                <?php else: ?>
                    <div style="width:150px; height:200px; background:#eee; border-radius:8px; border:1px solid #ddd; display:flex; align-items:center; justify-content:center; color:#999;">
                        <i class="bx bx-user bx-lg"></i>
                    </div>
                <?php endif; ?>
                <p class="text-muted mt-2 small">Foto tidak bisa diubah sendiri</p>
            </div>

            <div class="col-md-9">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NIS</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['nis']) ?>" readonly disabled />
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NISN</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['nisn']) ?>" readonly disabled />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['nama']) ?>" readonly disabled />
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['jenis_kelamin']) ?>" readonly disabled />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tempat Lahir</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['tempat_lahir'] ?? '-') ?>" readonly disabled />
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['tanggal_lahir'] ?? '-') ?>" readonly disabled />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['nama_kelas'] ?? 'Belum ada kelas') ?>" readonly disabled />
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['status_aktif']) ?>" readonly disabled />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No Telepon</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['no_telepon'] ?? '-') ?>" readonly disabled />
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NIK</label>
                        <input type="text" class="form-control" value="<?= esc($siswa['nik'] ?? '-') ?>" readonly disabled />
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" rows="2" readonly disabled><?= esc($siswa['alamat'] ?? '-') ?></textarea>
                </div>
                <div class="alert alert-info">
                    <i class="bx bx-info-circle me-1"></i> Jika ada perubahan data, silakan hubungi operator sekolah.
                </div>
            </div>
        </div>

        <div class="mt-3">
            <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>