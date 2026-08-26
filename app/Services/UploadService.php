<?php

namespace App\Services;

class UploadService
{
    /**
     * Proses upload, resize (rasio 3:4), dan kompresi foto
     *
     * @param object $file       Instance dari \CodeIgniter\HTTP\Files\UploadedFile
     * @param string $targetDir  Path absolut folder tujuan (FCPATH . 'uploads/.../')
     * @param string $prefix     Prefix nama file (misal 'guru' atau 'siswa')
     * @param int    $id         ID record untuk nama file unik
     * @param int    $width      Lebar target (default 300)
     * @param int    $height     Tinggi target (default 400)
     * @param int    $quality    Kualitas kompresi 0-100 (default 75)
     * @return array             ['status' => bool, 'path' => string, 'error' => string]
     */
    public function compressAndResize($file, string $targetDir, string $prefix, int $id, int $width = 300, int $height = 400, int $quality = 75): array
    {
        // Validasi dasar
        if (!$file || !$file->isValid()) {
            return ['status' => false, 'path' => '', 'error' => 'File tidak valid.'];
        }

        // Cek MIME (izin PNG & JPG/JPEG)
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, ['image/png', 'image/jpeg', 'image/jpg'])) {
            return ['status' => false, 'path' => '', 'error' => 'Format harus PNG atau JPG/JPEG.'];
        }

        // Cek ukuran (max 2MB)
        if ($file->getSize() > 2 * 1024 * 1024) {
            return ['status' => false, 'path' => '', 'error' => 'Ukuran file maksimal 2MB.'];
        }

        // Buat folder jika belum ada
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        // Generate nama file: prefix_id_timestamp.jpg (selalu JPG agar kompresi efektif)
        $newName = $prefix . '_' . $id . '_' . time() . '.jpg';
        $fullPath = $targetDir . $newName;

        // Pindahkan file sementara
        if (!$file->move($targetDir, $newName)) {
            return ['status' => false, 'path' => '', 'error' => 'Gagal memindahkan file.'];
        }

        // Proses resize & kompresi
        try {
            $image = \Config\Services::image()
                ->withFile($fullPath)
                ->resize($width, $height, true, 'height') // maintain aspect ratio, max height
                ->save($fullPath, $quality);

            // Opsional: jika ukuran masih > 200KB, turunkan quality
            if (filesize($fullPath) > 200 * 1024) {
                $image->save($fullPath, 60);
            }

            return [
                'status' => true,
                'path' => str_replace(FCPATH, '', $fullPath), // relative path untuk DB
                'error' => ''
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'path' => '',
                'error' => 'Gagal memproses gambar: ' . $e->getMessage()
            ];
        }
    }
}
