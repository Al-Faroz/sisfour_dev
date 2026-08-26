<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Input Presensi Siswa</h5>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form id="formPresensi" action="<?= base_url('presensi/siswa/save') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id_kelas" value="<?= $kelas['id'] ?? 0 ?>">
            <input type="hidden" name="latitude" id="latitude" value="">
            <input type="hidden" name="longitude" id="longitude" value="">

            <!-- FILTER TANGGAL & SESI -->
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?? date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sesi <span class="text-danger">*</span></label>
                    <select name="sesi" class="form-select" required>
                        <option value="Sesi Awal" <?= ($sesi ?? 'Sesi Awal') == 'Sesi Awal' ? 'selected' : '' ?>>Sesi Awal</option>
                        <option value="Sesi Akhir" <?= ($sesi ?? 'Sesi Awal') == 'Sesi Akhir' ? 'selected' : '' ?>>Sesi Akhir</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kelas</label>
                    <input type="text" class="form-control" value="<?= esc($kelas['nama_kelas'] ?? '-') ?>" readonly disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100" id="btnSimpan">Simpan Presensi</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered" id="tablePresensi">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th width="350">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($siswaList)): ?>
                            <?php foreach ($siswaList as $key => $siswa): ?>
                                <?php
                                    $existing = $presensiMap[$siswa['id']] ?? null;
                                $status = $existing ? $existing['status'] : 'Hadir';
                                ?>
                                <tr>
                                    <td><?= $key + 1 ?></td>
                                    <td><?= esc($siswa['nisn']) ?></td>
                                    <td><strong><?= esc($siswa['nama']) ?></strong></td>
                                    <td>
                                        <input type="hidden" name="id_siswa[]" value="<?= $siswa['id'] ?>">
                                        <input type="hidden" name="status[]" value="<?= $status ?>" class="status-hidden">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <?php
                                                $statuses = ['Hadir', 'Sakit', 'Izin', 'Alpha'];
                                $colors = ['success', 'warning', 'info', 'danger'];
                                foreach ($statuses as $idx => $st):
                                    $isActive = ($status == $st);
                                    ?>
                                            <button type="button" class="btn btn-outline-<?= $colors[$idx] ?> toggle-status <?= $isActive ? 'btn-' . $colors[$idx] . ' active' : '' ?>" 
                                                    data-status="<?= $st ?>" 
                                                    data-color="<?= $colors[$idx] ?>">
                                                <?= $st ?>
                                            </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted">Tidak ada siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <a href="<?= base_url('presensi/siswa') ?>" class="btn btn-secondary">Kembali</a>
                <span class="text-muted ms-3" id="lokasiStatus">Mengambil lokasi...</span>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tablePresensi').DataTable({
        paging: false,
        ordering: false,
        searching: false,
        info: false,
        responsive: true
    });

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            $('#latitude').val(position.coords.latitude);
            $('#longitude').val(position.coords.longitude);
            $('#lokasiStatus').html('<span class="text-success"><i class="bx bx-check-circle"></i> Lokasi terdeteksi</span>');
        }, function(error) {
            $('#lokasiStatus').html('<span class="text-warning"><i class="bx bx-error-circle"></i> Gagal ambil lokasi.</span>');
        });
    } else {
        $('#lokasiStatus').html('<span class="text-warning">Browser tidak support GPS</span>');
    }

    $(document).on('click', '.toggle-status', function() {
        var parent = $(this).closest('.btn-group');
        parent.find('.toggle-status').each(function() {
            var oldColor = $(this).data('color');
            $(this).removeClass('btn-' + oldColor + ' active btn-outline-' + oldColor);
            $(this).addClass('btn-outline-' + oldColor);
        });
        var status = $(this).data('status');
        var color = $(this).data('color');
        $(this).removeClass('btn-outline-' + color);
        $(this).addClass('btn-' + color + ' active');
        $(this).closest('td').find('.status-hidden').val(status);
    });

    $('#formPresensi').on('submit', function(e) {
        var lat = $('#latitude').val();
        var lng = $('#longitude').val();
        if (!lat || !lng) {
            Swal.fire({
                icon: 'warning',
                title: 'Lokasi Tidak Terdeteksi',
                text: 'Pastikan GPS aktif. Jika Anda Wali Kelas/Admin/Operator, presensi tetap bisa diinput tanpa lokasi.',
                confirmButtonText: 'Lanjutkan',
                showCancelButton: true,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#formPresensi')[0].submit();
                }
            });
            return false;
        }
    });
});
</script>
<?= $this->endSection() ?>