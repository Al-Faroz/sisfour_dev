<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Matrix Presensi Siswa</h5>
        <small class="text-muted">Data dari Sesi Awal</small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form method="GET" action="<?= base_url('laporan/presensi/matrix') ?>" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Kelas <span class="text-danger">*</span></label>
                <select name="kelas_id" class="form-select" required>
                    <option value="">Pilih Kelas</option>
                    <?php if (!empty($kelasList ?? [])): ?>
                        <?php foreach (($kelasList ?? []) as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= (isset($selectedKelas) && $selectedKelas == $k['id']) ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Bulan</label>
                <select name="bulan" class="form-select">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= (isset($bulan) && $bulan == $m) ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Tahun</label>
                <select name="tahun" class="form-select">
                    <?php for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= (isset($tahun) && $tahun == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">Tampilkan Matrix</button>
            </div>
        </form>

        <?php
            // Set default jika belum ada
            $bulan = $bulan ?? date('m');
$tahun = $tahun ?? date('Y');
$totalHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
?>

        <?php if (!empty($dataMatrix ?? [])): ?>
            <div class="table-responsive">
                <table class="table table-bordered datatable" id="tableMatrix">
                    <thead>
                        <tr>
                            <th rowspan="2">No</th>
                            <th rowspan="2">NISN</th>
                            <th rowspan="2">Nama Siswa</th>
                            <th colspan="4" class="text-center">Total</th>
                            <?php for ($day = 1; $day <= $totalHari; $day++): ?>
                                <th colspan="1" class="text-center"><?= $day ?></th>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th class="text-center">H</th>
                            <th class="text-center">S</th>
                            <th class="text-center">I</th>
                            <th class="text-center">A</th>
                            <?php for ($day = 1; $day <= $totalHari; $day++): ?>
                                <th></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dataMatrix as $key => $row): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= esc($row['nisn']) ?></td>
                                <td><?= esc($row['nama']) ?></td>
                                <td class="text-center"><span class="badge bg-success"><?= $row['total']['H'] ?></span></td>
                                <td class="text-center"><span class="badge bg-warning"><?= $row['total']['S'] ?></span></td>
                                <td class="text-center"><span class="badge bg-info"><?= $row['total']['I'] ?></span></td>
                                <td class="text-center"><span class="badge bg-danger"><?= $row['total']['A'] ?></span></td>
                                <?php for ($day = 1; $day <= $totalHari; $day++): ?>
                                    <td class="text-center">
                                        <?php
                                    $status = $row['per_tanggal'][$day] ?? '';
                                    if ($status):
                                        $color = 'secondary';
                                        if ($status == 'Hadir') {
                                            $color = 'success';
                                        } elseif ($status == 'Sakit') {
                                            $color = 'warning';
                                        } elseif ($status == 'Izin') {
                                            $color = 'info';
                                        } elseif ($status == 'Alpha') {
                                            $color = 'danger';
                                        }
                                    ?>
                                            <span class="badge bg-<?= $color ?>"><?= substr($status, 0, 1) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif (isset($selectedKelas) && $selectedKelas): ?>
            <div class="alert alert-info">Belum ada data presensi untuk kelas ini pada bulan tersebut.</div>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableMatrix').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false,
        paging: true,
        pageLength: 25,
        ordering: true,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
        }
    });
});
</script>
<?= $this->endSection() ?>