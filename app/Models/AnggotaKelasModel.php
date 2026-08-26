<?php

namespace App\Models;

use CodeIgniter\Model;

class AnggotaKelasModel extends Model
{
    protected $table = 'anggota_kelas';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = ['id_siswa', 'id_kelas', 'id_tahun'];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = null; // tidak ada updated_at di tabel ini

    /**
     * Ambil daftar siswa berdasarkan ID Kelas & Tahun
     */
    public function getSiswaByKelas(int $idKelas, int $idTahun)
    {
        return $this->db->table($this->table . ' ak')
            ->select('s.id, s.nis, s.nisn, s.nama, s.jenis_kelamin, s.foto')
            ->join('siswa s', 's.id = ak.id_siswa')
            ->where('ak.id_kelas', $idKelas)
            ->where('ak.id_tahun', $idTahun)
            ->where('s.deleted_at IS NULL')
            ->where('s.status_aktif', 'Aktif')
            ->get()
            ->getResultArray();
    }

    /**
     * Ambil kelas aktif seorang siswa berdasarkan tahun tertentu
     */
    public function getKelasSiswa(int $idSiswa, int $idTahun)
    {
        return $this->where('id_siswa', $idSiswa)
                    ->where('id_tahun', $idTahun)
                    ->first();
    }
}
