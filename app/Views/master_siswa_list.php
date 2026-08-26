<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <h5 class="mb-0">Data Siswa</h5>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('master/siswa/template') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bx bx-download me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportSiswa">
                <i class="bx bx-upload me-1"></i> Import Excel
            </button>
            <a href="<?= base_url('master/siswa/export?tingkat=' . ($tingkat ?? '') . '&kelas_id=' . ($kelas_id ?? '')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bx bx-file me-1"></i> Export Excel
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">
                <i class="bx bx-plus me-1"></i> Tambah Siswa
            </button>
        </div>
    </div>

    <div class="card-body">
        <!-- Filter Form -->
        <form method="GET" action="<?= base_url('master/siswa') ?>" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Filter Tingkat</label>
                <select name="tingkat" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Tingkat</option>
                    <option value="7" <?= (isset($tingkat) && $tingkat == 7) ? 'selected' : '' ?>>Tingkat 7</option>
                    <option value="8" <?= (isset($tingkat) && $tingkat == 8) ? 'selected' : '' ?>>Tingkat 8</option>
                    <option value="9" <?= (isset($tingkat) && $tingkat == 9) ? 'selected' : '' ?>>Tingkat 9</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Filter Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    <?php if (!empty($kelasList)): ?>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= (isset($kelas_id) && $kelas_id == $k['id']) ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>

        <?= $this->include('_flash') ?>

        <div class="table-responsive text-nowrap">
            <table class="table table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS / NISN</th>
                        <th>Nama Lengkap</th>
                        <th>JK</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($siswa)): ?>
                        <?php foreach ($siswa as $key => $s): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= esc($s['nis']) ?> / <strong><?= esc($s['nisn']) ?></strong></td>
                                <td><?= esc($s['nama']) ?></td>
                                <td><?= esc($s['jenis_kelamin']) ?></td>
                                <td><span class="badge bg-label-primary"><?= esc($s['nama_kelas'] ?? 'Belum ada kelas') ?></span></td>
                                <td><span class="badge bg-label-info"><?= esc($s['status_aktif']) ?></span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEditSiswa<?= $s['id'] ?>">
                                        <i class="bx bx-edit"></i> Edit
                                    </button>
                                    <!-- Tombol Pindah Kelas -->
                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalPindahKelas<?= $s['id'] ?>">
                                        <i class="bx bx-move"></i> Pindah Kelas
                                    </button>
                                    <a href="<?= base_url('master/siswa/delete/' . $s['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus data siswa ini?')">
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

<!-- Modal Tambah Siswa -->
<div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="<?= base_url('master/siswa/create') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">NIS <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nis" required placeholder="Nomor Induk Siswa" />
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">NISN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nisn" required placeholder="NISN (Password Login)" />
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Pilih Kelas <span class="text-danger">*</span></label>
                            <select name="id_kelas" class="form-select" required>
                                <option value="">Pilih Kelas</option>
                                <?php if (!empty($kelasList)): ?>
                                    <?php foreach ($kelasList as $k): ?>
                                        <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama" required placeholder="Nama lengkap siswa" />
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select class="form-select" name="jenis_kelamin" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" class="form-control" name="tempat_lahir" placeholder="Kota kelahiran" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tanggal_lahir" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">No Telepon</label>
                            <input type="text" class="form-control" name="no_telepon" placeholder="Nomor telepon" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIK</label>
                            <input type="text" class="form-control" name="nik" placeholder="NIK siswa" />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" name="alamat" rows="2" placeholder="Alamat domisili"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Excel Siswa -->
<div class="modal fade" id="modalImportSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/siswa/import') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Siswa via Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Kelas Tujuan Import <span class="text-danger">*</span></label>
                        <select name="id_kelas" class="form-select" required>
                            <option value="">Pilih Kelas</option>
                            <?php if (!empty($kelasList)): ?>
                                <?php foreach ($kelasList as $k): ?>
                                    <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="text-muted">Import dilakukan bertahap per kelas untuk mencegah kelebihan memori server.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih File Excel (.xlsx / .xls) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="file_excel" accept=".xlsx, .xls" required />
                        <small class="text-muted mt-2 d-block">Gunakan tombol <strong>Template Excel</strong> di atas. Proses menerapkan aturan <em>stop-on-error</em>.</small>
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

<!-- Modal Edit Siswa -->
<?php if (!empty($siswa)): ?>
    <?php foreach ($siswa as $s): ?>
    <div class="modal fade" id="modalEditSiswa<?= $s['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form action="<?= base_url('master/siswa/update/' . $s['id']) ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="PUT">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Data Siswa</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Preview Foto -->
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label">Foto Profil</label>
                                <div class="mb-2">
                                    <?php if (!empty($s['foto']) && file_exists(FCPATH . $s['foto'])): ?>
                                        <img src="<?= base_url($s['foto']) ?>" alt="Foto Profil" id="previewFotoSiswa<?= $s['id'] ?>" style="width:120px; height:160px; object-fit:cover; border-radius:8px; border:1px solid #ddd;" />
                                    <?php else: ?>
                                        <img src="#" alt="Preview Foto" id="previewFotoSiswa<?= $s['id'] ?>" style="width:120px; height:160px; object-fit:cover; border-radius:8px; border:1px solid #ddd; display:none;" />
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="form-control" name="foto" accept=".png,.jpg,.jpeg" id="fotoInputSiswa<?= $s['id'] ?>" />
                                <small class="text-muted">Format PNG atau JPG/JPEG, maks 2MB, rasio 3:4 (otomatis di-crop & kompresi)</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NIS <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nis" value="<?= esc($s['nis']) ?>" required />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NISN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nisn" value="<?= esc($s['nisn']) ?>" required />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama" value="<?= esc($s['nama']) ?>" required />
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="L" <?= ($s['jenis_kelamin'] == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= ($s['jenis_kelamin'] == 'P') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" class="form-control" name="tempat_lahir" value="<?= esc($s['tempat_lahir'] ?? '') ?>" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" class="form-control" name="tanggal_lahir" value="<?= esc($s['tanggal_lahir'] ?? '') ?>" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status Aktif</label>
                                <select class="form-select" name="status_aktif">
                                    <option value="Aktif" <?= ($s['status_aktif'] == 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                                    <option value="Lulus" <?= ($s['status_aktif'] == 'Lulus') ? 'selected' : '' ?>>Lulus</option>
                                    <option value="Pindah" <?= ($s['status_aktif'] == 'Pindah') ? 'selected' : '' ?>>Pindah</option>
                                    <option value="Keluar" <?= ($s['status_aktif'] == 'Keluar') ? 'selected' : '' ?>>Keluar</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No Telepon</label>
                                <input type="text" class="form-control" name="no_telepon" value="<?= esc($s['no_telepon'] ?? '') ?>" />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" name="alamat" rows="2"><?= esc($s['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $('#fotoInputSiswa<?= $s['id'] ?>').on('change', function(e) {
            var file = this.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB!');
                    this.value = '';
                    return;
                }
                var reader = new FileReader();
                reader.onload = function(event) {
                    var img = $('#previewFotoSiswa<?= $s['id'] ?>');
                    img.attr('src', event.target.result);
                    img.show();
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
    </script>
    <?php endforeach; ?>
<?php endif; ?>

<!-- ================================================================ -->
<!-- Modal Pindah Kelas (Baru)                                        -->
<!-- ================================================================ -->
<?php if (!empty($siswa)): ?>
    <?php foreach ($siswa as $s): ?>
    <div class="modal fade" id="modalPindahKelas<?= $s['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= base_url('master/siswa/pindah-kelas/' . $s['id']) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="PUT">
                    <div class="modal-header">
                        <h5 class="modal-title">Pindah Kelas: <?= esc($s['nama']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Kelas Saat Ini</label>
                            <input type="text" class="form-control" value="<?= esc($s['nama_kelas'] ?? 'Belum ada kelas') ?>" readonly disabled />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pilih Kelas Tujuan <span class="text-danger">*</span></label>
                            <select name="id_kelas_tujuan" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php if (!empty($kelasList)): ?>
                                    <?php foreach ($kelasList as $k): ?>
                                        <?php if ($k['id'] != ($s['id_kelas'] ?? 0)): ?>
                                            <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <small class="text-muted">Pilih kelas tujuan yang berbeda dari kelas saat ini.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info">Pindahkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>