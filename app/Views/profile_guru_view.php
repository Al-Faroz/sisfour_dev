<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Profile Guru</h5>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form action="<?= base_url('profile/guru/update') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="_method" value="PUT">

            <div class="row">
                <div class="col-md-3 text-center mb-3">
                    <div class="mb-2">
                        <?php if (!empty($guru['foto']) && file_exists(FCPATH . $guru['foto'])): ?>
                            <img src="<?= base_url($guru['foto']) ?>" alt="Foto Profil" id="previewFoto" style="width:150px; height:200px; object-fit:cover; border-radius:8px; border:1px solid #ddd;" />
                        <?php else: ?>
                            <img src="#" alt="Preview Foto" id="previewFoto" style="width:150px; height:200px; object-fit:cover; border-radius:8px; border:1px solid #ddd; display:none;" />
                        <?php endif; ?>
                    </div>
                    <input type="file" class="form-control" name="foto" accept=".png,.jpg,.jpeg" id="fotoInput" />
                    <small class="text-muted">PNG/JPG, maks 2MB, otomatis crop 3:4</small>
                </div>

                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIP</label>
                            <input type="text" class="form-control" value="<?= esc($guru['nip']) ?>" readonly disabled />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" value="<?= esc($guru['nama']) ?>" readonly disabled />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis Kelamin</label>
                            <input type="text" class="form-control" value="<?= esc($guru['jenis_kelamin']) ?>" readonly disabled />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status Kepegawaian</label>
                            <select class="form-select" name="status_kepegawaian">
                                <option value="">Pilih Status</option>
                                <option value="PNS" <?= ($guru['status_kepegawaian'] == 'PNS') ? 'selected' : '' ?>>PNS</option>
                                <option value="PPPK" <?= ($guru['status_kepegawaian'] == 'PPPK') ? 'selected' : '' ?>>PPPK</option>
                                <option value="NON ASN" <?= ($guru['status_kepegawaian'] == 'NON ASN') ? 'selected' : '' ?>>NON ASN</option>
                                <option value="Yayasan" <?= ($guru['status_kepegawaian'] == 'Yayasan') ? 'selected' : '' ?>>Yayasan</option>
                                <option value="Outsourcing" <?= ($guru['status_kepegawaian'] == 'Outsourcing') ? 'selected' : '' ?>>Outsourcing</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" class="form-control" name="tempat_lahir" value="<?= esc($guru['tempat_lahir'] ?? '') ?>" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tanggal_lahir" value="<?= esc($guru['tanggal_lahir'] ?? '') ?>" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">No Telepon</label>
                            <input type="text" class="form-control" name="no_telepon" value="<?= esc($guru['no_telepon'] ?? '') ?>" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?= esc($guru['email'] ?? '') ?>" />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" rows="2"><?= esc($guru['alamat'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#fotoInput').on('change', function(e) {
        var file = this.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file maksimal 2MB!');
                this.value = '';
                return;
            }
            var reader = new FileReader();
            reader.onload = function(event) {
                var img = $('#previewFoto');
                img.attr('src', event.target.result);
                img.show();
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
});
</script>
<?= $this->endSection() ?>