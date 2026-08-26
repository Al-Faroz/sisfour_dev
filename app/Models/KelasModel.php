<?php

namespace App\Models;

use CodeIgniter\Model;

class KelasModel extends Model
{
    protected $table = 'kelas';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['tingkat', 'rombel', 'nama_kelas', 'id_tahun'];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    /**
     * Ambil data kelas beserta nama tahun ajaran
     */
    public function getKelasWithTahun(?int $tahunId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('kelas.*, tahun_ajaran.nama_tahun');
        $builder->join('tahun_ajaran', 'tahun_ajaran.id = kelas.id_tahun', 'left');
        $builder->where('kelas.deleted_at IS NULL');

        if ($tahunId) {
            $builder->where('kelas.id_tahun', $tahunId);
        }

        return $builder->get()->getResultArray();
    }
}
