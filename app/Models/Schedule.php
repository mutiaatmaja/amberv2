<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Schedule extends Model
{
    /**
     * Sesi satu shift sesuai urutan, beserta kolom jam mulainya.
     */
    public const SESSIONS = [
        'CHECKIN' => 'checkin_time',
        'STANDBY_1' => 'standby_1_time',
        'PATROL_1' => 'patrol_1_time',
        'STANDBY_2' => 'standby_2_time',
        'PATROL_2' => 'patrol_2_time',
        'STANDBY_3' => 'standby_3_time',
        'CHECKOUT' => 'checkout_time',
    ];

    public const TIME_LABELS = [
        'checkin_time' => 'Checkin',
        'standby_1_time' => 'Standby 1',
        'patrol_1_time' => 'Patroli 1',
        'standby_2_time' => 'Standby 2',
        'patrol_2_time' => 'Patroli 2',
        'standby_3_time' => 'Standby 3',
        'checkout_time' => 'Checkout',
    ];

    protected $fillable = [
        'user_id',
        'checkin_time',
        'checkout_time',
        'standby_1_time',
        'patrol_1_time',
        'standby_2_time',
        'patrol_2_time',
        'standby_3_time',
    ];

    /**
     * Titik A, B, dan C satu patroli termasuk sesi yang sama.
     */
    public static function sessionForPoint(string $pointType): string
    {
        return preg_replace('/^(PATROL_\d)_[ABC]$/', '$1', $pointType);
    }

    public function timeForPoint(string $pointType): ?string
    {
        $column = self::SESSIONS[self::sessionForPoint($pointType)] ?? null;

        return $column ? $this->{$column} : null;
    }

    public function formattedTime(string $column): string
    {
        return $this->{$column} ? Carbon::parse($this->{$column})->format('H:i') : '-';
    }

    /**
     * Mencari sesi pertama yang jamnya tidak berurutan dalam 24 jam sejak
     * checkin. Standby 1 boleh dimulai bersamaan dengan checkin.
     *
     * @param  array<string, string>  $times  jam H:i per kolom
     */
    public static function firstOutOfOrderColumn(array $times): ?string
    {
        $checkin = Carbon::createFromFormat('!H:i', $times['checkin_time']);
        $previousOffset = -1;

        foreach (array_slice(self::SESSIONS, 1) as $column) {
            $time = Carbon::createFromFormat('!H:i', $times[$column]);
            $offset = ((int) $checkin->diffInMinutes($time) + 1440) % 1440;

            if ($offset <= $previousOffset) {
                return $column;
            }

            $previousOffset = $offset;
        }

        return null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
