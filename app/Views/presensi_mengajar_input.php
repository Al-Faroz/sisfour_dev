<?= $this->extend('main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Input Jurnal Mengajar</h5>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <span class="badge bg-primary"><?= esc($jadwal['nama_mapel'] ?? '-') ?></span>
            <span class="badge bg-info">Kelas: <?= esc($jadwal['nama_kelas'] ?? '-') ?></span>
            <span class="badge bg-success">Sesi: <?= esc($jadwal['sesi'] ?? '-') ?></span>
            <span class="badge bg-secondary"><?= esc($jadwal['hari'] ?? '-') ?></span>
        </div>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <?php if ($is_exists ?? false): ?>
            <div class="alert alert-warning">
                <i class="bx bx-info-circle me-2"></i> Jurnal untuk hari ini sudah diinput. Tidak bisa menginput ulang.
            </div>
            <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
        <?php else: ?>
            <form id="formJurnal" action="<?= base_url('presensi/mengajar/save') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id_jadwal" value="<?= $jadwal['id'] ?? 0 ?>">
                <input type="hidden" name="tanggal" value="<?= $tanggal ?? date('Y-m-d') ?>">
                <input type="hidden" name="latitude" id="latitude" value="">
                <input type="hidden" name="longitude" id="longitude" value="">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" id="statusJurnal" class="form-select" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Hadir">Hadir</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                        </select>
                        <small class="text-muted">Geofencing hanya untuk status <strong>Hadir</strong></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Materi <span class="text-danger">*</span></label>
                        <textarea name="materi" class="form-control" rows="3" required placeholder="Isikan materi yang diajarkan..."></textarea>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary" id="btnSimpan">Simpan Jurnal</button>
                    <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
                    <span class="text-muted ms-3" id="lokasiStatus">Mengambil lokasi...</span>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Ambil lokasi GPS
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            $('#latitude').val(position.coords.latitude);
            $('#longitude').val(position.coords.longitude);
            $('#lokasiStatus').html('<span class="text-success"><i class="bx bx-check-circle"></i> Lokasi terdeteksi</span>');
        }, function(error) {
            $('#lokasiStatus').html('<span class="text-warning"><i class="bx bx-error-circle"></i> Gagal ambil lokasi, tapi masih bisa input (kecuali status Hadir)</span>');
        });
    } else {
        $('#lokasiStatus').html('<span class="text-warning">Browser tidak support GPS</span>');
    }

    $('#formJurnal').on('submit', function(e) {
        var status = $('#statusJurnal').val();
        var lat = $('#latitude').val();
        var lng = $('#longitude').val();

        if (status == 'Hadir' && (!lat || !lng)) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Lokasi Tidak Terdeteksi',
                text: 'Untuk status Hadir, wajib mengaktifkan GPS dan izinkan akses lokasi.',
                confirmButtonText: 'OK'
            });
        }
    });
});
</script>
<?= $this->endSection() ?>