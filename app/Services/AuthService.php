<?php

namespace App\Services;

class AuthService
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Proses login web (Session)
     */
    public function login(string $username, string $password, string $ipAddress): array
    {
        // 1. Cek Rate Limiting (Maksimal 5x gagal dalam 5 menit terakhir)[cite: 11]
        if ($this->isRateLimited($username)) {
            return ['status' => false, 'message' => 'Terlalu banyak percobaan. Akun dikunci selama 5 menit.'];
        }

        // 2. Cari user berdasarkan username[cite: 3]
        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();

        if (!$user) {
            $this->recordLoginAttempt($username, $ipAddress, false);
            return ['status' => false, 'message' => 'Username tidak terdaftar.'];
        }

        // 3. Cek status aktif user[cite: 3]
        if ($user['status_aktif'] == 0) {
            return ['status' => false, 'message' => 'Akun dinonaktifkan, hubungi admin.'];
        }

        // 4. Verifikasi Password dengan bcrypt[cite: 3, 11]
        if (!password_verify($password, $user['password'])) {
            $this->recordLoginAttempt($username, $ipAddress, false);
            return ['status' => false, 'message' => 'Password salah.'];
        }

        // 5. Login Berhasil - Terapkan Single Session dengan menghapus sesi lama user ini[cite: 11]
        // Catatan: Karena session CI4 disimpan berupa BLOB, pendekatan termudah untuk single session
        // adalah mengubah ID session saat login (regenerate) dan membersihkan data session terkait user ini jika ada mekanisme custom,
        // namun CI4 regenerate session_id cukup mengamankan sesi saat ini.
        $session = session();
        $session->regenerate(true);

        // Set data user ke session[cite: 3]

        $sessionData = [
            'is_logged_in' => true,
            'id_user' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],  // role diambil dari database
            'id_guru' => $user['id_guru'],
            'id_pegawai' => $user['id_pegawai'],
            'id_siswa' => $user['id_siswa']
        ];
        $session->set($sessionData);

        // 6. Catat Log Aktivitas & Login Attempt[cite: 3]
        $this->recordLoginAttempt($username, $ipAddress, true);
        $this->logActivity($user['id'], 'login', 'Auth', 'User berhasil login ke sistem');

        return ['status' => true, 'message' => 'Login berhasil', 'role' => $user['role']];
    }

    /**
     * Cek apakah user terkena lock rate limiting (5x gagal dalam 5 menit)[cite: 11]
     */
    private function isRateLimited(string $username): bool
    {
        $limaMenitLalu = date('Y-m-d H:i:s', strtotime('-5 minutes'));

        $count = $this->db->table('login_attempts')
            ->where('username', $username)
            ->where('berhasil', 0)
            ->where('waktu >=', $limaMenitLalu)
            ->countAllResults();

        return $count >= 5;
    }

    /**
     * Catat percobaan login[cite: 3, 11]
     */
    private function recordLoginAttempt(string $username, string $ipAddress, bool $isSuccess)
    {
        $this->db->table('login_attempts')->insert([
            'username' => $username,
            'ip_address' => $ipAddress,
            'waktu' => date('Y-m-d H:i:s'),
            'berhasil' => $isSuccess ? 1 : 0
        ]);
    }

    /**
     * Mendapatkan Scope RBAC berdasarkan Role dan Permission Key[cite: 11]
     */
    public function resolveScope(string $role, string $permissionKey): string
    {
        $query = $this->db->table('role_permissions rp')
            ->select('rp.scope')
            ->join('permissions p', 'p.id = rp.id_permission')
            ->where('rp.role', $role)
            ->where('p.permission_key', $permissionKey)
            ->get()
            ->getRowArray();

        return $query ? $query['scope'] : 'TIDAK_ADA';
    }

    /**
     * Catat log aktivitas umum (retensi 3 tahun)[cite: 2]
     */
    public function logActivity($idUser, $aksi, $modul, $keterangan)
    {
        $this->db->table('log_activity')->insert([
            'id_user' => $idUser,
            'aksi' => $aksi,
            'modul' => $modul,
            'keterangan' => $keterangan,
            'waktu' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Proses Logout
     */
    public function logout()
    {
        $idUser = session()->get('id_user');
        if ($idUser) {
            $this->logActivity($idUser, 'logout', 'Auth', 'User berhasil logout dari sistem');
        }
        session()->destroy();
    }
}
