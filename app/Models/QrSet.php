<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class QrSet extends Model
{
    /**
     * Titik absen satpam yang dicatat dalam satu shift, sesuai urutan sesi.
     */
    public const POINT_TYPES = [
        'CHECKIN',
        'STANDBY_1',
        'PATROL_1_A',
        'PATROL_1_B',
        'PATROL_1_C',
        'STANDBY_2',
        'PATROL_2_A',
        'PATROL_2_B',
        'PATROL_2_C',
        'STANDBY_3',
        'CHECKOUT',
    ];

    /**
     * Stiker QR satpam. Satu stiker STANDBY dipakai untuk semua sesi standby.
     */
    public const QR_POINT_TYPES = [
        'CHECKIN',
        'STANDBY',
        'PATROL_1_A',
        'PATROL_1_B',
        'PATROL_1_C',
        'PATROL_2_A',
        'PATROL_2_B',
        'PATROL_2_C',
        'CHECKOUT',
    ];

    protected $fillable = [
        'code',
        'token_prefix',
        'is_active',
        'activated_at',
        'generated_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }

    public static function pointLabel(string $pointType): string
    {
        return match ($pointType) {
            'CHECKIN' => 'Checkin',
            'STANDBY' => 'Pos Standby',
            'STANDBY_1' => 'Standby 1',
            'PATROL_1_A' => 'Patroli 1 - Titik A',
            'PATROL_1_B' => 'Patroli 1 - Titik B',
            'PATROL_1_C' => 'Patroli 1 - Titik C',
            'STANDBY_2' => 'Standby 2',
            'PATROL_2_A' => 'Patroli 2 - Titik A',
            'PATROL_2_B' => 'Patroli 2 - Titik B',
            'PATROL_2_C' => 'Patroli 2 - Titik C',
            'STANDBY_3' => 'Standby 3',
            'CHECKOUT' => 'Checkout',
            default => $pointType,
        };
    }

    /**
     * Jenis stiker QR yang dipakai untuk mencatat sebuah titik absen.
     */
    public static function qrPointTypeFor(string $pointType): string
    {
        return str_starts_with($pointType, 'STANDBY') ? 'STANDBY' : $pointType;
    }

    /**
     * Jumlah titik yang sudah discan pada tiap patroli.
     *
     * @param  Collection<string, AttendanceLog>  $logsByPointType
     * @return array<string, string>
     */
    public static function patrolProgress(Collection $logsByPointType): array
    {
        return collect(['Patroli 1' => 'PATROL_1_', 'Patroli 2' => 'PATROL_2_'])
            ->map(function (string $prefix) use ($logsByPointType): string {
                $points = array_filter(self::POINT_TYPES, fn (string $type): bool => str_starts_with($type, $prefix));

                $scanned = array_filter($points, fn (string $type): bool => $logsByPointType->has($type));

                return count($scanned).'/'.count($points).' titik';
            })
            ->all();
    }

    public function points(): HasMany
    {
        return $this->hasMany(QrSetPoint::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }
}
