<?php

namespace App\Models;

use CodeIgniter\Model;

class GuruModel extends Model
{
    protected $table = 'guru';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'nip', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'no_telepon', 'email', 'status_kepegawaian', 'foto'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function isNipTaken(string $nip, ?int $excludeId = null): bool
    {
        $db = \Config\Database::connect();

        $builderGuru = $this->where('nip', $nip);
        if ($excludeId) {
            $builderGuru->where('id !=', $excludeId);
        }
        $countGuru = $builderGuru->countAllResults();

        $builderPegawai = $db->table('pegawai')->where('nip', $nip);
        $countPegawai = $builderPegawai->countAllResults();

        return ($countGuru > 0 || $countPegawai > 0);
    }
}
