<?php

namespace App\Services;

use App\Models\GuruModel;
use App\Models\JadwalGuruModel;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\TahunAjaranModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class JadwalGuruService
{
    protected $jadwalModel;
    protected $guruModel;
    protected $kelasModel;
    protected $mapelModel;
    protected $tahunAjaranModel;

    public function __construct()
    {
        $this->jadwalModel = new JadwalGuruModel();
        $this->guruModel = new GuruModel();
        $this->kelasModel = new KelasModel();
        $this->mapelModel = new MataPelajaranModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Validasi bentrok overlap jam untuk guru atau kelas di hari yang sama
     */
    public function cekBentrok($idGuru, $idKelas, $hari, $jamMulai, $jamSelesai, $idTahun, $excludeId = null)
    {
        // Ambil semua jadwal aktif di tahun dan hari yang sama
        $builder = $this->jadwalModel->where('id_tahun', $idTahun)
                                     ->where('hari', $hari)
                                     ->where('status_jadwal', 'Aktif');

        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        $jadwalList = $builder->findAll();

        foreach ($jadwalList as $j) {
            // Cek apakah rentang jam overlap: (StartA < EndB) AND (EndA > StartB)
            $isOverlap = ($jamMulai < $j['jam_selesai']) && ($jamSelesai > $j['jam_mulai']);

            if ($isOverlap) {
                // 1. Bentrok Guru
                if ($j['id_guru'] == $idGuru) {
                    return 'Guru yang bersangkutan sudah memiliki jadwal mengajar pada jam tersebut.';
                }
                // 2. Bentrok Kelas (Tidak ada team teaching, 1 kelas 1 jam hanya 1 guru)
                if ($j['id_kelas'] == $idKelas) {
                    return 'Kelas tersebut sudah memiliki jadwal pelajaran pada jam tersebut.';
                }
            }
        }

        return null; // Tidak bentrok
    }

    /**
     * Import Jadwal Guru via Excel dengan Stop-on-Error & Validasi Overlap
     */
    public function importJadwal($filePath)
    {
        $tahunAktif = $this->tahunAjaranModel->where('status_aktif', 1)->first();
        if (!$tahunAktif) {
            return ['status' => 'error', 'message' => 'Tidak ada tahun ajaran yang aktif. Aktifkan tahun ajaran terlebih dahulu.'];
        }
        $idTahun = $tahunAktif['id'];

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            // Lewati baris header (baris 1)
            unset($rows[1]);

            $importedData = [];
            $errors = [];

            foreach ($rows as $index => $row) {
                $nip = trim($row['A'] ?? ''); // Kolom A: NIP Guru
                $namaKelas = trim($row['B'] ?? ''); // Kolom B: Nama Kelas (contoh: 7-A)
                $kodeMapel = trim($row['C'] ?? ''); // Kolom C: Kode Mapel
                $hari = trim($row['D'] ?? ''); // Kolom D: Hari (Senin, Selasa, dst)
                $jamMulai = trim($row['E'] ?? ''); // Kolom E: Jam Mulai (HH:MM)
                $jamSelesai = trim($row['F'] ?? ''); // Kolom F: Jam Selesai (HH:MM)
                $sesi = trim($row['G'] ?? ''); // Kolom G: Sesi (Sesi Awal / Sesi Akhir / Non Sesi)

                if (empty($nip) && empty($namaKelas)) {
                    continue;
                } // Baris kosong diabaikan

                // Cari ID Guru berdasarkan NIP
                $guru = $this->guruModel->where('nip', $nip)->first();
                if (!$guru) {
                    $errors[] = "Baris $index: Guru dengan NIP $nip tidak ditemukan.";
                    continue;
                }

                // Cari ID Kelas berdasarkan nama_kelas
                $kelas = $this->kelasModel->where('nama_kelas', $namaKelas)->where('id_tahun', $idTahun)->first();
                if (!$kelas) {
                    $errors[] = "Baris $index: Kelas $namaKelas tidak ditemukan pada tahun ajaran aktif.";
                    continue;
                }

                // Cari ID Mata Pelajaran berdasarkan kode_mapel
                $mapel = $this->mapelModel->where('kode_mapel', $kodeMapel)->first();
                if (!$mapel) {
                    $errors[] = "Baris $index: Mata pelajaran dengan kode $kodeMapel tidak ditemukan.";
                    continue;
                }

                // Validasi bentrok overlap jam[cite: 14]
                $pesanBentrok = $this->cekBentrok($guru['id'], $kelas['id'], $hari, $jamMulai, $jamSelesai, $idTahun);
                if ($pesanBentrok) {
                    $errors[] = "Baris $index (Kelas $namaKelas / Guru NIP $nip): $pesanBentrok";
                    continue;
                }

                $importedData[] = [
                    'id_guru' => $guru['id'],
                    'id_kelas' => $kelas['id'],
                    'id_mapel' => $mapel['id'],
                    'id_tahun' => $idTahun,
                    'hari' => $hari,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'sesi' => $sesi,
                    'status_jadwal' => 'Aktif'
                ];
            }

            // Prinsip Masterplan: Jika ada error baris, proses berhenti total tanpa menyimpan apapun[cite: 14]
            if (!empty($errors)) {
                return [
                    'status' => 'error',
                    'message' => 'Import gagal karena ditemukan kesalahan validasi/bentrok.',
                    'errors' => $errors
                ];
            }

            // Sebelum import jadwal baru, nonaktifkan jadwal lama yang aktif[cite: 14]
            $this->jadwalModel->where('id_tahun', $idTahun)->set(['status_jadwal' => 'Nonaktif'])->update();

            // Simpan data jadwal baru
            if (!empty($importedData)) {
                $this->jadwalModel->insertBatch($importedData);
            }

            return ['status' => 'success', 'message' => 'Jadwal guru berhasil diimport dan diaktifkan.'];

        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Gagal membaca file Excel: ' . $e->getMessage()];
        }
    }
}
