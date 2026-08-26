<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <h5 class="mb-0">Data Guru & Pengajar</h5>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('master/guru/template') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bx bx-download me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportGuru">
                <i class="bx bx-upload me-1"></i> Import Excel
            </button>
            <a href="<?= base_url('master/guru/export' . (!empty($selectedMapel) ? '?mapel=' . $selectedMapel : '')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bx bx-file me-1"></i> Export Excel
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahGuru">
                <i class="bx bx-plus me-1"></i> Tambah Guru
            </button>
        </div>
    </div>

    <div class="card-body">
        <?= $this->include('_flash') ?>

        <!-- Filter -->
        <form method="GET" action="<?= base_url('master/guru') ?>" class="row g-3 mb-4 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Filter Mata Pelajaran</label>
                <select name="mapel" class="form-select select2" onchange="this.form.submit()">
                    <option value="">Semua Mata Pelajaran</option>
                    <?php if (!empty($mataPelajaran)): ?>
                        <?php foreach ($mataPelajaran as $mp): ?>
                            <option value="<?= $mp['id'] ?>" <?= (isset($selectedMapel) && $selectedMapel == $mp['id']) ? 'selected' : '' ?>>
                                <?= esc($mp['nama_mapel']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>

        <div class="table-responsive text-nowrap">
            <table class="table table-bordered datatable" id="tableGuru">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIP</th>
                        <th>Nama Lengkap & Gelar</th>
                        <th>JK</th>
                        <th>No Telepon</th>
                        <th>Status</th>
                        <th>Foto</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($guru)): ?>
                        <?php foreach ($guru as $key => $g): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><strong><?= esc($g['nip']) ?></strong></td>
                                <td><?= esc($g['nama']) ?></td>
                                <td><?= esc($g['jenis_kelamin']) ?></td>
                                <td><?= esc($g['no_telepon'] ?? '-') ?></td>
                                <td><span class="badge bg-label-info"><?= esc($g['status_kepegawaian'] ?? 'Belum diatur') ?></span></td>
                                <td>
                                    <?php if (!empty($g['foto']) && file_exists(FCPATH . $g['foto'])): ?>
                                        <img src="<?= base_url($g['foto']) ?>" alt="Foto Guru" style="width:50px; height:66px; object-fit:cover; border-radius:4px;" />
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $role = session()->get('role');
                            $userGuruId = session()->get('id_guru');
                            $canEdit = false;
                            if (in_array($role, ['admin', 'operator']) || ($role == 'guru' && $userGuruId == $g['id'])) {
                                $canEdit = true;
                            }
                            ?>
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEditGuru<?= $g['id'] ?>">
                                            <i class="bx bx-edit"></i> Edit
                                        </button>
                                    <?php endif; ?>
                                    <a href="#" class="btn btn-sm btn-outline-danger btn-hapus-guru" data-id="<?= $g['id'] ?>" data-nama="<?= esc($g['nama']) ?>">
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

<!-- Modal Tambah Guru -->
<div class="modal fade" id="modalTambahGuru" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="<?= base_url('master/guru/create') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Guru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nip" required placeholder="Masukkan NIP" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama" required placeholder="Nama lengkap beserta gelar" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select class="form-select" name="jenis_kelamin" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status Kepegawaian</label>
                            <select class="form-select" name="status_kepegawaian">
                                <option value="">Pilih Status</option>
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                                <option value="NON ASN">NON ASN</option>
                                <option value="Yayasan">Yayasan</option>
                                <option value="Outsourcing">Outsourcing</option>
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
                            <input type="text" class="form-control" name="no_telepon" placeholder="08xxxxxxxxxx" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" placeholder="email@domain.com" />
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

<!-- Modal Edit Guru (dengan upload foto & biodata lengkap) -->
<?php if (!empty($guru)): ?>
    <?php foreach ($guru as $g): ?>
    <div class="modal fade" id="modalEditGuru<?= $g['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form action="<?= base_url('master/guru/update/' . $g['id']) ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="PUT">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Data Guru: <?= esc($g['nama']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Preview Foto -->
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label">Foto Profil</label>
                                <div class="mb-2">
                                    <?php if (!empty($g['foto']) && file_exists(FCPATH . $g['foto'])): ?>
                                        <img src="<?= base_url($g['foto']) ?>" alt="Foto Profil" id="previewFoto<?= $g['id'] ?>" style="width:120px; height:160px; object-fit:cover; border-radius:8px; border:1px solid #ddd;" />
                                    <?php else: ?>
                                        <img src="#" alt="Preview Foto" id="previewFoto<?= $g['id'] ?>" style="width:120px; height:160px; object-fit:cover; border-radius:8px; border:1px solid #ddd; display:none;" />
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="form-control" name="foto" accept=".png,.jpg,.jpeg" id="fotoInput<?= $g['id'] ?>" />
                                <small class="text-muted">Format PNG atau JPG/JPEG, maks 2MB, rasio 3:4 (otomatis di-crop & kompresi)</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NIP <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nip" value="<?= esc($g['nip']) ?>" required />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama" value="<?= esc($g['nama']) ?>" required />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="L" <?= ($g['jenis_kelamin'] == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= ($g['jenis_kelamin'] == 'P') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status Kepegawaian</label>
                                <select class="form-select" name="status_kepegawaian">
                                    <option value="">Pilih Status</option>
                                    <option value="PNS" <?= ($g['status_kepegawaian'] == 'PNS') ? 'selected' : '' ?>>PNS</option>
                                    <option value="PPPK" <?= ($g['status_kepegawaian'] == 'PPPK') ? 'selected' : '' ?>>PPPK</option>
                                    <option value="NON ASN" <?= ($g['status_kepegawaian'] == 'NON ASN') ? 'selected' : '' ?>>NON ASN</option>
                                    <option value="Yayasan" <?= ($g['status_kepegawaian'] == 'Yayasan') ? 'selected' : '' ?>>Yayasan</option>
                                    <option value="Outsourcing" <?= ($g['status_kepegawaian'] == 'Outsourcing') ? 'selected' : '' ?>>Outsourcing</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" class="form-control" name="tempat_lahir" value="<?= esc($g['tempat_lahir'] ?? '') ?>" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" class="form-control" name="tanggal_lahir" value="<?= esc($g['tanggal_lahir'] ?? '') ?>" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No Telepon</label>
                                <input type="text" class="form-control" name="no_telepon" value="<?= esc($g['no_telepon'] ?? '') ?>" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?= esc($g['email'] ?? '') ?>" />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" name="alamat" rows="2"><?= esc($g['alamat'] ?? '') ?></textarea>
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
        $('#fotoInput<?= $g['id'] ?>').on('change', function(e) {
            var file = this.files[0];
            if (file) {
                // Validasi ukuran (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB!');
                    this.value = '';
                    return;
                }
                var reader = new FileReader();
                reader.onload = function(event) {
                    var img = $('#previewFoto<?= $g['id'] ?>');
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

<!-- Modal Import Excel Guru -->
<div class="modal fade" id="modalImportGuru" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/guru/import') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Guru via Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih File Excel (.xlsx / .xls) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="file_excel" accept=".xlsx, .xls" required />
                        <small class="text-muted mt-2 d-block">
                            Gunakan tombol <strong>Template Excel</strong> di atas. Template hanya terdiri dari 3 kolom dasar: NIP, Nama Lengkap, dan Jenis Kelamin. Kelengkapan biodata dapat diisi lewat menu Edit. Proses import menerapkan aturan <em>stop-on-error</em>.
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

<?= $this->section('scripts') ?>
<script>
$(function() {
    if (!$.fn.DataTable.isDataTable('#tableGuru')) {
        $('#tableGuru').DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 25,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
            }
        });
    }

    $('.select2').select2({
        theme: 'bootstrap-5'
    });

    $(document).on('click', '.btn-hapus-guru', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus Guru?',
            text: "Yakin ingin menghapus data guru " + nama + "?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '<?= base_url('master/guru/delete/') ?>' + id;
            }
        });
    });
});
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>