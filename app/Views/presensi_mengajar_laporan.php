<?= $this->extend('main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Laporan Jurnal Mengajar</h5>
        <small class="text-muted">Tahun Ajaran: <?= esc($tahunAktif['nama_tahun'] ?? '-') ?></small>
    </div>
    <div class="card-body">
        <?= $this->include('_flash') ?>

        <form method="GET" action="<?= base_url('presensi/mengajar/laporan') ?>" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" class="form-control" value="<?= $tanggalAwal ?? date('Y-m-01') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" class="form-control" value="<?= $tanggalAkhir ?? date('Y-m-t') ?>">
            </div>

            <?php if (isset($isGuru) && $isGuru): ?>
                <!-- Guru: readonly -->
                <div class="col-md-3">
                    <label class="form-label">Guru</label>
                    <input type="text" class="form-control" value="<?= esc(session()->get('username')) ?>" readonly disabled>
                    <input type="hidden" name="guru_id" value="<?= session()->get('id_guru') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select">
                        <option value="">Semua Kelas</option>
                        <?php if (!empty($kelasOptions ?? [])): ?>
                            <?php foreach (($kelasOptions ?? []) as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= (isset($selectedKelas) && $selectedKelas == $k['id']) ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            <?php else: ?>
                <!-- Admin/Operator/Pimpinan: bisa pilih guru dan kelas dinamis -->
                <div class="col-md-3">
                    <label class="form-label">Guru</label>
                    <select name="guru_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Guru</option>
                        <?php if (!empty($guruList ?? [])): ?>
                            <?php foreach ($guruList as $g): ?>
                                <option value="<?= $g['id'] ?>" <?= (isset($selectedGuru) && $selectedGuru == $g['id']) ? 'selected' : '' ?>><?= esc($g['nama']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select">
                        <option value="">Semua Kelas</option>
                        <?php if (!empty($kelasOptions ?? [])): ?>
                            <?php foreach (($kelasOptions ?? []) as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= (isset($selectedKelas) && $selectedKelas == $k['id']) ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered datatable" id="tableJurnal">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Guru</th>
                        <th>Kelas</th>
                        <th>Mapel</th>
                        <th>Status</th>
                        <th>Materi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($jurnalList ?? [])): ?>
                        <?php foreach ($jurnalList as $key => $j): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= date('d-m-Y', strtotime($j['tanggal'])) ?></td>
                                <td><?= esc($j['hari'] ?? '-') ?></td>
                                <td><?= esc($j['jam_mulai'] ?? '-') ?> - <?= esc($j['jam_selesai'] ?? '-') ?></td>
                                <td><?= esc($j['nama_guru'] ?? '-') ?></td>
                                <td><span class="badge bg-label-primary"><?= esc($j['nama_kelas'] ?? '-') ?></span></td>
                                <td><?= esc($j['nama_mapel'] ?? '-') ?></td>
                                <td>
                                    <?php
                                        $badgeColor = 'secondary';
                            if ($j['status'] == 'Hadir') {
                                $badgeColor = 'success';
                            } elseif ($j['status'] == 'Izin') {
                                $badgeColor = 'warning';
                            } elseif ($j['status'] == 'Sakit') {
                                $badgeColor = 'danger';
                            }
                            ?>
                                    <span class="badge bg-<?= $badgeColor ?>"><?= esc($j['status']) ?></span>
                                </td>
                                <td><?= esc($j['materi']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center text-muted">Tidak ada data jurnal.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>