<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Revisi Presensi Siswa</h5>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form id="formRevisi" action="<?= base_url('presensi/siswa/revisi') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id_kelas" value="<?= $kelas['id'] ?? 0 ?>">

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
                    <button type="submit" class="btn btn-warning w-100" id="btnSimpan">Simpan Revisi</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered" id="tableRevisi">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Status Saat Ini</th>
                            <th width="350">Revisi Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($siswaList)): ?>
                            <?php foreach ($siswaList as $key => $siswa): ?>
                                <?php
                                    $existing = $presensiMap[$siswa['id']] ?? null;
                                $currentStatus = $existing ? $existing['status'] : 'Belum ada';
                                $status = $existing ? $existing['status'] : 'Hadir';
                                ?>
                                <tr>
                                    <td><?= $key + 1 ?></td>
                                    <td><?= esc($siswa['nisn']) ?></td>
                                    <td><strong><?= esc($siswa['nama']) ?></strong></td>
                                    <td>
                                        <?php if ($existing): ?>
                                            <span class="badge bg-<?= $this->statusBadgeColor($currentStatus) ?>"><?= $currentStatus ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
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
                            <tr><td colspan="5" class="text-center text-muted">Tidak ada siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <a href="<?= base_url('presensi/siswa') ?>" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableRevisi').DataTable({
        paging: false,
        ordering: false,
        searching: false,
        info: false,
        responsive: true
    });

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
});
</script>
<?= $this->endSection() ?>