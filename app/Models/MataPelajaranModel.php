<?php

namespace App\Models;

use CodeIgniter\Model;

class MataPelajaranModel extends Model
{
    protected $table = 'mata_pelajaran';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';

    // Hard delete karena tabel mata_pelajaran tidak memiliki kolom deleted_at di skema[cite: 37]
    protected $useSoftDeletes = false;

    // Kolom yang diizinkan untuk di-insert/update[cite: 37]
    protected $allowedFields = ['nama_mapel', 'kode_mapel'];

    // Timestamps aktif untuk created_at dan updated_at[cite: 37]
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
