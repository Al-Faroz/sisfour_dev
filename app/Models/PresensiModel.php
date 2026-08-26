<?php

namespace App\Models;

use CodeIgniter\Model;

class PresensiModel extends Model
{
    protected $table = 'presensi';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'id_siswa', 'nama_siswa_snapshot', 'id_kelas', 'id_tahun',
        'tanggal', 'sesi', 'status', 'id_guru_input'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = null;

    /**
     * Ambil presensi siswa untuk suatu kelas & tanggal
     */
    public function getPresensiByKelasTanggal(int $idKelas, string $tanggal, string $sesi)
    {
        return $this->where('id_kelas', $idKelas)
                    ->where('tanggal', $tanggal)
                    ->where('sesi', $sesi)
                    ->findAll();
    }

    /**
     * Ambil presensi siswa untuk suatu siswa & bulan
     */
    public function getPresensiBySiswaBulan(int $idSiswa, string $bulan, int $tahun)
    {
        return $this->where('id_siswa', $idSiswa)
                    ->where('MONTH(tanggal)', $bulan)
                    ->where('YEAR(tanggal)', $tahun)
                    ->findAll();
    }

    /**
     * Hitung total Alpha dalam 14 hari terakhir untuk EWS
     */
    public function countAlphaLast14Days(int $idSiswa, string $tanggalMulai)
    {
        return $this->where('id_siswa', $idSiswa)
                    ->where('status', 'Alpha')
                    ->where('sesi', 'Sesi Awal')
                    ->where('tanggal >=', $tanggalMulai)
                    ->countAllResults();
    }

    /**
     * Cek apakah presensi sudah ada (unique key)
     */
    public function isPresensiExists(int $idSiswa, string $tanggal, string $sesi)
    {
        return $this->where('id_siswa', $idSiswa)
                    ->where('tanggal', $tanggal)
                    ->where('sesi', $sesi)
                    ->first() !== null;
    }
}
