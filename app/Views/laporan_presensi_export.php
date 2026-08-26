<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Export Laporan Presensi</h5>
        <small class="text-muted">Tahun Ajaran Aktif: <strong><?= esc($tahunAktif['nama_tahun'] ?? 'Belum ada') ?></strong></small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form method="GET" action="<?= base_url('laporan/presensi/generate') ?>" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Jenis Export <span class="text-danger">*</span></label>
                <select name="jenis" class="form-select" id="jenisExport" required>
                    <option value="">Pilih Jenis</option>
                    <option value="bulanan">Per Bulan</option>
                    <option value="semester">Per Semester</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kelas <span class="text-danger">*</span></label>
                <select name="kelas_id" class="form-select" required>
                    <option value="">Pilih Kelas</option>
                    <?php if (!empty($kelasList ?? [])): ?>
                        <?php foreach (($kelasList ?? []) as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3" id="fieldBulan">
                <label class="form-label">Bulan <span class="text-danger">*</span></label>
                <select name="bulan" class="form-select">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == date('m') ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3" id="fieldSemester" style="display:none;">
                <label class="form-label">Semester <span class="text-danger">*</span></label>
                <select name="semester" class="form-select">
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap" <?= date('n') >= 1 && date('n') <= 6 ? 'selected' : '' ?>>Genap</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-success"><i class="bx bx-file"></i> Export Excel</button>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
            </div>
        </form>

        <div class="alert alert-info mt-4">
            <i class="bx bx-info-circle me-2"></i>
            <strong>Catatan:</strong>
            <ul class="mb-0">
                <li>Data presensi yang diexport berdasarkan tahun ajaran aktif dan hanya sesi <strong>AWAL</strong> untuk perhitungan total H/S/I/A.</li>
                <li>Export Per Bulan menampilkan AW/AK per tanggal.</li>
                <li>Export Per Semester menampilkan rekap per bulan (H/S/I/A).</li>
            </ul>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#jenisExport').on('change', function() {
        var val = $(this).val();
        if (val == 'bulanan') {
            $('#fieldBulan').show();
            $('#fieldSemester').hide();
        } else if (val == 'semester') {
            $('#fieldBulan').hide();
            $('#fieldSemester').show();
        } else {
            $('#fieldBulan').hide();
            $('#fieldSemester').hide();
        }
    });
    $('#jenisExport').trigger('change');
});
</script>
<?= $this->endSection() ?>