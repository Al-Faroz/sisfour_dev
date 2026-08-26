<?php

namespace App\Models;

use CodeIgniter\Model;

class SiswaModel extends Model
{
    protected $table = 'siswa';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'no_telepon', 'nik', 'kebutuhan_khusus', 'disabilitas',
        'nomor_kip_pip', 'nama_ayah_kandung', 'nama_ibu_kandung', 'nama_wali',
        'foto', 'status_aktif', 'tanggal_mutasi', 'keterangan_mutasi'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    /**
     * Ambil data siswa dengan filter tingkat dan kelas melalui tabel anggota_kelas
     */
    public function getSiswaByFilter(?int $tingkat = null, ?int $kelasId = null, ?int $tahunId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('siswa.*, kelas.nama_kelas, kelas.tingkat, kelas.rombel');
        $builder->join('anggota_kelas', 'anggota_kelas.id_siswa = siswa.id', 'left');
        $builder->join('kelas', 'kelas.id = anggota_kelas.id_kelas', 'left');
        $builder->where('siswa.deleted_at IS NULL');

        if ($tahunId) {
            $builder->where('anggota_kelas.id_tahun', $tahunId);
        }
        if ($tingkat) {
            $builder->where('kelas.tingkat', $tingkat);
        }
        if ($kelasId) {
            $builder->where('kelas.id', $kelasId);
        }

        return $builder->get()->getResultArray();
    }
}
