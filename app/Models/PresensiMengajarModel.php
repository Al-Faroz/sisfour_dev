<?php

namespace App\Models;

use CodeIgniter\Model;

class PresensiMengajarModel extends Model
{
    protected $table = 'presensi_mengajar';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'id_guru', 'nama_guru_snapshot', 'id_jadwal', 'id_kelas',
        'id_tahun', 'tanggal', 'status', 'materi'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = null;

    /**
     * Cek apakah jurnal sudah diisi (unique key: id_jadwal, tanggal)
     */
    public function isJurnalExists(int $idJadwal, string $tanggal)
    {
        return $this->where('id_jadwal', $idJadwal)
                    ->where('tanggal', $tanggal)
                    ->first() !== null;
    }

    /**
     * Ambil jurnal untuk suatu jadwal dalam rentang tanggal
     */
    public function getJurnalByJadwalRange(int $idJadwal, string $tanggalAwal, string $tanggalAkhir)
    {
        return $this->where('id_jadwal', $idJadwal)
                    ->where('tanggal >=', $tanggalAwal)
                    ->where('tanggal <=', $tanggalAkhir)
                    ->orderBy('tanggal', 'ASC')
                    ->findAll();
    }

    /**
     * Ambil jurnal untuk suatu guru dalam rentang tanggal
     */
    public function getJurnalByGuruRange(int $idGuru, string $tanggalAwal, string $tanggalAkhir)
    {
        return $this->where('id_guru', $idGuru)
                    ->where('tanggal >=', $tanggalAwal)
                    ->where('tanggal <=', $tanggalAkhir)
                    ->orderBy('tanggal', 'ASC')
                    ->findAll();
    }

    /**
     * Ambil jurnal untuk suatu kelas dalam rentang tanggal
     */
    public function getJurnalByKelasRange(int $idKelas, string $tanggalAwal, string $tanggalAkhir)
    {
        return $this->where('id_kelas', $idKelas)
                    ->where('tanggal >=', $tanggalAwal)
                    ->where('tanggal <=', $tanggalAkhir)
                    ->orderBy('tanggal', 'ASC')
                    ->findAll();
    }
}
