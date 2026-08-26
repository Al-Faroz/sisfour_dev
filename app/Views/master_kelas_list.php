<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h5 class="mb-0">Data Kelas & Rombel</h5>
            <small class="text-muted">Tahun Ajaran Aktif: <strong><?= esc($tahunAktif['nama_tahun'] ?? 'Belum ada') ?></strong></small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKelas">
                <i class="bx bx-plus me-1"></i> Tambah Kelas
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
                        <th>Nama Kelas</th>
                        <th>Tingkat</th>
                        <th>Rombel</th>
                        <th>Tahun Ajaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($kelas)): ?>
                        <?php foreach ($kelas as $key => $k): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><strong><?= esc($k['nama_kelas']) ?></strong></td>
                                <td><?= esc($k['tingkat']) ?></td>
                                <td><?= esc($k['rombel']) ?></td>
                                <td><?= esc($k['nama_tahun'] ?? '-') ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEditKelas<?= $k['id'] ?>">
                                        <i class="bx bx-edit"></i> Edit
                                    </button>

                                    <?php if ($k['tingkat'] != 9): ?>
                                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalNaikKelas<?= $k['id'] ?>">
                                            <i class="bx bx-up-arrow-alt"></i> Kenaikan
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= base_url('master/kelas/lulus/' . $k['id']) ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Proses kelulusan untuk seluruh siswa di kelas ini? Status siswa akan diubah menjadi Lulus.')">
                                            <i class="bx bx-check-shield"></i> Luluskan
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?= base_url('master/kelas/delete/' . $k['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus kelas ini?')">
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

<!-- Modal Tambah Kelas -->
<div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/kelas/create') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kelas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tingkat <span class="text-danger">*</span></label>
                        <select name="tingkat" class="form-select" required>
                            <option value="">Pilih Tingkat</option>
                            <option value="7">7</option>
                            <option value="8">8</option>
                            <option value="9">9</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rombel (Huruf) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="rombel" required placeholder="Contoh: A, B, C" style="text-transform: uppercase;" />
                        <small class="text-muted">Nama kelas akan otomatis digabung (misal: tingkat 7 + rombel A = 7-A).</small>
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

<!-- Modal Edit & Kenaikan Kelas -->
<?php if (!empty($kelas)): ?>
    <?php foreach ($kelas as $k): ?>
    <div class="modal fade" id="modalEditKelas<?= $k['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= base_url('master/kelas/update/' . $k['id']) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="PUT">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Kelas: <?= esc($k['nama_kelas']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Tingkat <span class="text-danger">*</span></label>
                            <select name="tingkat" class="form-select" required>
                                <option value="7" <?= ($k['tingkat'] == 7) ? 'selected' : '' ?>>7</option>
                                <option value="8" <?= ($k['tingkat'] == 8) ? 'selected' : '' ?>>8</option>
                                <option value="9" <?= ($k['tingkat'] == 9) ? 'selected' : '' ?>>9</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rombel <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="rombel" value="<?= esc($k['rombel']) ?>" required style="text-transform: uppercase;" />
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

    <?php if ($k['tingkat'] != 9): ?>
    <div class="modal fade" id="modalNaikKelas<?= $k['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= base_url('master/kelas/naik/' . $k['id']) ?>" method="POST">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title">Proses Kenaikan Kelas: <?= esc($k['nama_kelas']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">Seluruh siswa di kelas <strong><?= esc($k['nama_kelas']) ?></strong> akan dipindahkan ke kelas tujuan berikut secara otomatis:</p>
                        <div class="mb-3">
                            <label class="form-label">Pilih Kelas Tujuan <span class="text-danger">*</span></label>
                            <select name="kelas_tujuan_id" class="form-select" required>
                                <option value="">Pilih Kelas Tujuan</option>
                                <?php foreach ($kelas as $kt): ?>
                                    <?php if ($kt['id'] != $k['id']): ?>
                                        <option value="<?= $kt['id'] ?>"><?= $kt['nama_kelas'] ?> (<?= $kt['nama_tahun'] ?>)</option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pastikan kelas tujuan pada tahun ajaran baru sudah dibuat sebelumnya.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info">Proses Kenaikan Kelas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>