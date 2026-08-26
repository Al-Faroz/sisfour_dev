# 📑 Rangkuman Progres Pengembangan — SisisFour

**MTsN 4 Jombang**  
*Tanggal: 23 Agustus 2026*

---

## 1. Tahap 1: Setup Project & Arsitektur Dasar

* **Lingkungan & Stack**: Dibangun menggunakan CodeIgniter 4 (Composer, versi stabil terbaru), PHP 8.2.12, dan database MySQL (XAMPP lokal `sisfour_dev`)[cite: 41].
* **Struktur Folder & Keamanan**:
  * Seluruh isi folder `public/` dipindahkan ke root project untuk menyesuaikan dengan arsitektur hosting produksi [*single public_html*](cite: 41).
  * Pemisahan direktori antara `assets/` (aset statis tema yang masuk versioning Git) dan `uploads/` (data runtime dinamis yang tidak masuk Git) di root project[cite: 41].
  * Pengamanan folder sensitif (`app/`, `writable/`, `vendor/`, `.env`) serta direktori `uploads/` menggunakan file `.htaccess` guna mencegah eksekusi skrip ilegal[cite: 41].

---

## 2. Tahap 2: Database Schema & Migrasi

* **Skema & Seeder**: Seluruh struktur database dibangun menggunakan **CI4 Migrations** dan data referensi awal di-seed menggunakan **CI4 Seeder**[cite: 33].
* **Aturan Relasi (*Foreign Key Behavior*)**:
  * Diterapkan *FK constraint* aktif di level database dengan aturan `RESTRICT` untuk melindungi data transaksional/historis[cite: 33].
  * **Pengecualian Khusus**: Relasi `presensi.id_siswa` dan `presensi_mengajar.id_guru` menggunakan aturan `ON DELETE SET NULL` yang disertai kolom *snapshot* nama (`nama_siswa_snapshot` & `nama_guru_snapshot`) agar laporan historis tetap aman dan terbaca meskipun master data aslinya dihapus permanen[cite: 33].
* **Soft Delete**: Diterapkan pada 6 tabel master utama (`guru`, `pegawai`, `siswa`, `kelas`, `tahun_ajaran`, dan `mapping_wali_kelas`) untuk mendukung fitur *recycle bin* tanpa batas waktu[cite: 33].

---

## 3. Tahap 3: Autentikasi & RBAC (Role-Based Access Control)

* **Mekanisme Keamanan Login**:
  * Menggunakan *password hashing* berbasis bcrypt (`password_hash`)[cite: 37, 46].
  * **Rate Limiting**: 5 kali percobaan gagal berturut-turut akan mengunci akun selama 5 menit yang tercatat di tabel `login_attempts`[cite: 37, 46].
  * Sesi disimpan di database menggunakan driver `ci_sessions` dengan masa *timeout* 2 jam *idle*[cite: 37, 46].
  * **Single Active Session**: Login di perangkat baru secara otomatis meng-invalidate sesi atau token lama[cite: 37, 46].
* **Role & Scope**: Mendukung 6 role utama (`admin`, `operator`, `pimpinan`, `bk`, `guru`, `siswa`) beserta 5 tingkat *scope* akses (`SEMUA`, `KELAS_DIAMPU`, `KELAS_TERJADWAL`, `DIRI_SENDIRI`, `TIDAK_ADA`)[cite: 37, 46].
* **Menu Dinamis**: Menu navigasi samping ditarik secara dinamis dari tabel `menus` dan `role_menus` berdasarkan hak akses role aktif[cite: 38].

---

## 4. Tahap 4: Master Data — Modul Guru

* **Selarasan Kamus Data Tabel `guru`**:
  * Struktur kolom tabel `guru` murni terdiri dari: `id`, `nip`, `nama`, `jenis_kelamin`, `deleted_at`, `created_at`, dan `updated_at` [sesuai spesifikasi skema ERD/kamus data](cite: 33).
* **Fitur Utama Modul Guru**:
  * **Auto-Create User Account**: Saat data guru baru ditambahkan, sistem otomatis mendaftarkan akun ke tabel `users` dengan username dan password default berupa NIP yang di-hash menggunakan bcrypt[cite: 33].
  * **Validasi NIP Lintas Tabel**: Menerapkan fungsi validasi (`isNipTaken()`) yang memeriksa duplikasi NIP secara bersamaan antara tabel `guru` dan tabel `pegawai`[cite: 33].
  * **Soft Delete & Recycle Bin**: Mendukung penghapusan data secara lembut [*soft delete*](cite: 33).
  * **Download Template Excel**: Menyediakan fitur unduh format file Excel resmi untuk keperluan import[cite: 33].
  * **Import Excel dengan Prinsip *Stop-on-Error***: Proses import membaca file menggunakan PhpSpreadsheet; jika ditemukan baris yang tidak valid atau duplikat NIP, proses berhenti total tanpa menyimpan perubahan apa pun serta menampilkan laporan baris yang gagal[cite: 33].
  * **Export Excel**: Menyediakan rekap data guru dalam format Excel tabel polos dengan judul laporan di baris paling atas[cite: 33].

# 📑 Catatan Perubahan & Penyesuaian Modul Master Guru — SisisFour

**MTsN 4 Jombang**  
*Tanggal: 23 Agustus 2026*

---

## 1. Ringkasan Perubahan Struktur Tabel & Fitur Guru

* **Penambahan Kolom Biodata**: Berdasarkan referensi database operasional, tabel `guru` diperbarui melalui sintaks SQL untuk menampung kelengkapan biodata kepegawaian yang komprehensif[cite: 2], meliputi:
  * `tempat_lahir` & `tanggal_lahir`[cite: 2]
  * `alamat` [tipe teks domisili](cite: 2)
  * `no_telepon`[cite: 2]
  * `email`[cite: 2]
  * `status_kepegawaian` (ENUM: `PNS`, `PPPK`, `NON ASN`, `Yayasan`, `Outsourcing`)[cite: 2]
  * `foto` [path penyimpanan opsional](cite: 2)
* **Penyempurnaan Model & Controller**:
  * `$allowedFields` pada `GuruModel` diperbarui total untuk mengizinkan seluruh kolom biodata baru masuk ke dalam proses *insert* dan *update*.
  * Method `create` dan `update` di `MasterGuru` controller disesuaikan guna menangkap input data lengkap.
* **Standarisasi Template & Export Excel**:
  * **Import Excel**: Template import tetap dipertahankan ringkas (hanya memuat 3 kolom utama: `NIP`, `Nama Lengkap & Gelar`, `Jenis Kelamin`) untuk memudahkan operator melakukan input massal awal.
  * **Export Excel**: Fitur export direvisi total agar selaras dengan struktur tabel baru, menampilkan rekap komprehensif (NIP, Nama, Jenis Kelamin, Tempat/Tanggal Lahir, No Telepon, Email, Status Kepegawaian, dan Alamat) dengan judul laporan bersih di baris paling atas[cite: 8].

---

## 2. Implikasi Fitur: Pengelolaan Mandiri Data oleh Guru (Self-Service Profile)

Sejalan dengan keputusan bahwa data tambahan seperti alamat, nomor telepon, email, tempat/tanggal lahir, hingga foto profil tidak diwajibkan saat import awal oleh operator, sistem dirancang untuk mendukung **pengeditan mandiri (*self-service*)** di akun masing-masing guru ke depannya:

1. **Akses Berbasis Scope (`DIRI_SENDIRI`)**:
   * Setiap guru yang login ke dalam sistem menggunakan kredensial NIP mereka akan terhubung secara relasional ke data profil mereka sendiri melalui kolom `id_guru` di tabel `users`[cite: 7].
2. **Pendelegasian Pembaruan Profil**:
   * Guru diberikan hak akses untuk memperbarui informasi kontak pribadi (nomor telepon, email, alamat domisili) serta data pendukung lainnya secara mandiri melalui menu profil akun mereka tanpa harus bergantung pada intervensi Admin atau Operator.
3. **Integritas Data Kepegawaian Utama**:
   * Meskipun data personal dapat dikelola secara mandiri oleh masing-masing guru, atribut inti kepegawaian yang bersifat administratif ketat (seperti **NIP** dan **Status Kepegawaian**) tetap dilindungi dan hanya dapat dikelola oleh hak akses level *Admin/Operator* guna menjaga validitas data madrasah.
