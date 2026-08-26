<?php

namespace App\Services;

class GeofencingService
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Hitung jarak menggunakan Haversine formula (dalam meter)
     */
    public function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meter

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Cek apakah lokasi berada dalam radius geofencing
     */
    public function isWithinRadius(float $latDevice, float $lngDevice): bool
    {
        // Ambil setting dari database
        $settings = $this->db->table('setting_sistem')
            ->whereIn('setting_key', ['koordinat_lat', 'koordinat_lng', 'radius_geofencing', 'geofencing_aktif'])
            ->get()
            ->getResultArray();

        $config = [];
        foreach ($settings as $s) {
            $config[$s['setting_key']] = $s['setting_value'];
        }

        // Cek apakah geofencing aktif
        if (!isset($config['geofencing_aktif']) || $config['geofencing_aktif'] != 1) {
            return true; // Geofencing OFF, semua lokasi dianggap valid
        }

        $latSekolah = (float) ($config['koordinat_lat'] ?? -7.533383);
        $lngSekolah = (float) ($config['koordinat_lng'] ?? 112.217607);
        $radius = (float) ($config['radius_geofencing'] ?? 500);

        $jarak = $this->haversine($latSekolah, $lngSekolah, $latDevice, $lngDevice);

        return $jarak <= $radius;
    }

    /**
     * Cek apakah geofencing aktif secara global
     */
    public function isGeofencingActive(): bool
    {
        $setting = $this->db->table('setting_sistem')
            ->where('setting_key', 'geofencing_aktif')
            ->get()
            ->getRowArray();

        return $setting && $setting['setting_value'] == 1;
    }
}
