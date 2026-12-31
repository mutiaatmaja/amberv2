<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'early_tolerance_minutes',
        'late_tolerance_minutes',
        'auto_checkout_grace_minutes',
        'require_gps',
        'limit_gps_radius',
        'work_latitude',
        'work_longitude',
        'gps_radius_meters',
        'show_map',
    ];

    protected function casts(): array
    {
        return [
            'early_tolerance_minutes' => 'integer',
            'late_tolerance_minutes' => 'integer',
            'auto_checkout_grace_minutes' => 'integer',
            'require_gps' => 'boolean',
            'limit_gps_radius' => 'boolean',
            'work_latitude' => 'float',
            'work_longitude' => 'float',
            'gps_radius_meters' => 'integer',
            'show_map' => 'boolean',
        ];
    }

    /**
     * Pesan penolakan bila lokasi scan di luar radius lokasi kerja, atau null
     * bila lokasi diterima maupun pembatasan radius tidak aktif.
     */
    public function radiusRejectionMessage(?float $latitude, ?float $longitude): ?string
    {
        if (! $this->limit_gps_radius) {
            return null;
        }

        if ($latitude === null || $longitude === null || $this->work_latitude === null || $this->work_longitude === null) {
            return 'Lokasi Anda tidak dapat diperiksa. Aktifkan GPS atau hubungi admin.';
        }

        $distance = $this->distanceFromWorkInMeters($latitude, $longitude);

        if ($distance <= $this->gps_radius_meters) {
            return null;
        }

        return 'Anda berada '.number_format(ceil($distance), 0, ',', '.')." m dari lokasi kerja, maksimal {$this->gps_radius_meters} m.";
    }

    /**
     * Jarak garis lurus di permukaan bumi dengan rumus haversine.
     */
    private function distanceFromWorkInMeters(float $latitude, float $longitude): float
    {
        $latitudeDelta = deg2rad($latitude - $this->work_latitude);
        $longitudeDelta = deg2rad($longitude - $this->work_longitude);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($this->work_latitude)) * cos(deg2rad($latitude)) * sin($longitudeDelta / 2) ** 2;

        return 2 * 6371000 * asin(min(1, sqrt($haversine)));
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'early_tolerance_minutes' => 30,
            'late_tolerance_minutes' => 0,
            'auto_checkout_grace_minutes' => 0,
            'require_gps' => true,
            'limit_gps_radius' => false,
            'gps_radius_meters' => 100,
            'show_map' => true,
        ]);
    }
}
