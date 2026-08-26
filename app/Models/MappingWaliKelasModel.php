<?php

namespace App\Models;

use CodeIgniter\Model;

class MappingWaliKelasModel extends Model
{
    protected $table = 'mapping_wali_kelas';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['id_guru', 'id_kelas', 'id_tahun'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    /**
     * Ambil mapping wali kelas dengan detail guru, kelas, tahun
     */
    public function getMappingWithDetails(?int $tahunId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('mw.id, g.nip, g.nama as nama_guru, k.nama_kelas, t.nama_tahun');
        $builder->join('guru g', 'g.id = mw.id_guru', 'left');
        $builder->join('kelas k', 'k.id = mw.id_kelas', 'left');
        $builder->join('tahun_ajaran t', 't.id = mw.id_tahun', 'left');
        $builder->where('mw.deleted_at IS NULL');
        if ($tahunId) {
            $builder->where('mw.id_tahun', $tahunId);
        }
        return $builder->get()->getResultArray();
    }
}
