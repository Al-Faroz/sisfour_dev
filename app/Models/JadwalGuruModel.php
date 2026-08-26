<?php

namespace App\Models;

use CodeIgniter\Model;

class JadwalGuruModel extends Model
{
    protected $table = 'jadwal_guru';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_guru', 'id_kelas', 'id_mapel', 'id_tahun',
        'hari', 'jam_mulai', 'jam_selesai', 'sesi', 'status_jadwal'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function getJadwalWithDetails(?int $tahunId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('jadwal_guru.*, guru.nama as nama_nama_guru, guru.nip, kelas.nama_kelas, mata_pelajaran.nama_mapel');
        $builder->join('guru', 'guru.id = jadwal_guru.id_guru', 'left');
        $builder->join('kelas', 'kelas.id = jadwal_guru.id_kelas', 'left');
        $builder->join('mata_pelajaran', 'mata_pelajaran.id = jadwal_guru.id_mapel', 'left');
        $builder->where('jadwal_guru.status_jadwal', 'Aktif');

        if ($tahunId) {
            $builder->where('jadwal_guru.id_tahun', $tahunId);
        }

        return $builder->get()->getResultArray();
    }
}
