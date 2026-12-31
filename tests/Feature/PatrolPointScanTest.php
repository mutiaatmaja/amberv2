<?php

namespace Tests\Feature;

use App\Models\AttendanceCycle;
use App\Models\AttendanceLog;
use App\Models\QrSet;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PatrolPointScanTest extends TestCase
{
    use RefreshDatabase;

    private const DAY_SHIFT = [
        'checkin_time' => '08:30',
        'standby_1_time' => '11:00',
        'patrol_1_time' => '15:00',
        'standby_2_time' => '16:00',
        'patrol_2_time' => '19:00',
        'standby_3_time' => '20:00',
        'checkout_time' => '20:30',
    ];

    private const NIGHT_SHIFT = [
        'checkin_time' => '20:30',
        'standby_1_time' => '23:00',
        'patrol_1_time' => '01:00',
        'standby_2_time' => '02:00',
        'patrol_2_time' => '04:00',
        'standby_3_time' => '06:00',
        'checkout_time' => '08:30',
    ];

    public function test_full_day_shift_records_eleven_points_with_patrol_points_in_any_order(): void
    {
        $satpam = $this->createSatpam(self::DAY_SHIFT);

        $this->scanSequence($satpam, [
            ['2026-12-10 08:30', 'CHECKIN'],
            ['2026-12-10 11:05', 'STANDBY'],
            ['2026-12-10 15:00', 'PATROL_1_C'],
            ['2026-12-10 15:10', 'PATROL_1_A'],
            ['2026-12-10 15:59', 'PATROL_1_B'],
            ['2026-12-10 16:00', 'STANDBY'],
            ['2026-12-10 19:05', 'PATROL_2_B'],
            ['2026-12-10 19:15', 'PATROL_2_C'],
            ['2026-12-10 19:25', 'PATROL_2_A'],
            ['2026-12-10 20:05', 'STANDBY'],
            ['2026-12-10 20:25', 'CHECKOUT'],
        ]);

        $this->assertCompletedShift();
    }

    public function test_full_night_shift_records_eleven_points_across_midnight(): void
    {
        $satpam = $this->createSatpam(self::NIGHT_SHIFT);

        $this->scanSequence($satpam, [
            ['2026-12-10 20:30', 'CHECKIN'],
            ['2026-12-11 00:30', 'STANDBY'],
            ['2026-12-11 01:05', 'PATROL_1_A'],
            ['2026-12-11 01:15', 'PATROL_1_B'],
            ['2026-12-11 01:25', 'PATROL_1_C'],
            ['2026-12-11 02:10', 'STANDBY'],
            ['2026-12-11 04:05', 'PATROL_2_A'],
            ['2026-12-11 04:15', 'PATROL_2_B'],
            ['2026-12-11 04:25', 'PATROL_2_C'],
            ['2026-12-11 06:10', 'STANDBY'],
            ['2026-12-11 08:29', 'CHECKOUT'],
        ]);

        $this->assertCompletedShift();
    }

    public function test_second_patrol_sticker_is_rejected_during_first_patrol(): void
    {
        $satpam = $this->createSatpam(self::DAY_SHIFT);
        $this->scanSequence($satpam, [['2026-12-10 08:30', 'CHECKIN']]);

        $this->scanAt($satpam, '2026-12-10 15:10', 'PATROL_2_A')->assertSessionHas('toast.type', 'error');

        $this->assertDatabaseHas('attendance_logs', ['point_type' => 'PATROL_2_A', 'status' => 'rejected', 'reason' => 'too_early']);
    }

    public function test_patrol_point_is_rejected_after_next_session_starts(): void
    {
        $satpam = $this->createSatpam(self::DAY_SHIFT);
        $this->scanSequence($satpam, [['2026-12-10 08:30', 'CHECKIN']]);

        $this->scanAt($satpam, '2026-12-10 16:00', 'PATROL_1_B')->assertSessionHas('toast.type', 'error');

        $this->assertDatabaseHas('attendance_logs', ['point_type' => 'PATROL_1_B', 'status' => 'rejected', 'reason' => 'outside_window']);
    }

    public function test_standby_sticker_is_rejected_while_patrol_is_running(): void
    {
        $satpam = $this->createSatpam(self::DAY_SHIFT);
        $this->scanSequence($satpam, [['2026-12-10 08:30', 'CHECKIN']]);

        $this->scanAt($satpam, '2026-12-10 15:10', 'STANDBY')->assertSessionHas('toast.message', 'Sekarang bukan waktu standby.');

        $this->assertDatabaseHas('attendance_logs', ['point_type' => 'STANDBY', 'status' => 'rejected', 'reason' => 'not_standby_time']);
        $this->get($this->scanUrl('STANDBY'))->assertSee('Sekarang Bukan Waktu Standby');
    }

    public function test_repeated_patrol_point_is_not_counted_twice(): void
    {
        $satpam = $this->createSatpam(self::DAY_SHIFT);
        $this->scanSequence($satpam, [
            ['2026-12-10 08:30', 'CHECKIN'],
            ['2026-12-10 15:00', 'PATROL_1_A'],
            ['2026-12-10 15:05', 'PATROL_1_C'],
        ]);

        $this->scanAt($satpam, '2026-12-10 15:10', 'PATROL_1_A')->assertSessionHas('toast.type', 'error');

        $this->assertDatabaseCount('attendance_logs', 3);
        $this->get($this->scanUrl('PATROL_1_A'))->assertSee('Patroli 1: 2/3 titik')->assertSee('Patroli 2: 0/3 titik');
        $this->get(route('dashboard'))->assertSee('Patroli 1: 2/3 titik');
    }

    public function test_second_patrol_runs_until_checkout_when_standby_3_is_not_set(): void
    {
        $satpam = $this->createSatpam([...self::DAY_SHIFT, 'standby_3_time' => null]);

        $this->scanSequence($satpam, [
            ['2026-12-10 08:30', 'CHECKIN'],
            ['2026-12-10 20:15', 'PATROL_2_A'],
        ]);

        $this->assertDatabaseHas('attendance_logs', ['point_type' => 'PATROL_2_A', 'status' => 'accepted']);
    }

    private function assertCompletedShift(): void
    {
        $this->assertSame(AttendanceCycle::STATUS_CLOSED, AttendanceCycle::query()->sole()->status);
        $this->assertEqualsCanonicalizing(
            [
                'CHECKIN', 'STANDBY_1', 'PATROL_1_A', 'PATROL_1_B', 'PATROL_1_C', 'STANDBY_2',
                'PATROL_2_A', 'PATROL_2_B', 'PATROL_2_C', 'STANDBY_3', 'CHECKOUT',
            ],
            AttendanceLog::query()->where('status', 'accepted')->pluck('point_type')->all(),
        );
    }

    /**
     * @param  list<array{0: string, 1: string}>  $scans
     */
    private function scanSequence(User $satpam, array $scans): void
    {
        foreach ($scans as [$time, $qrPointType]) {
            $this->scanAt($satpam, $time, $qrPointType)
                ->assertRedirect($this->scanUrl($qrPointType))
                ->assertSessionHas('toast.type', 'success');
        }
    }

    private function scanAt(User $satpam, string $time, string $qrPointType): TestResponse
    {
        $this->travelTo($time);

        return $this->actingAs($satpam)->post($this->scanUrl($qrPointType), ['latitude' => -6.2, 'longitude' => 106.8]);
    }

    private function scanUrl(string $qrPointType): string
    {
        return route('attendance.store', ['token' => 'TOKEN-'.$qrPointType, 'pointType' => $qrPointType]);
    }

    /**
     * @param  array<string, string|null>  $schedule
     */
    private function createSatpam(array $schedule): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'satpam'], ['display_name' => 'Satpam']);
        $satpam = User::factory()->create();
        $satpam->addRole($role);
        Schedule::query()->create(['user_id' => $satpam->id, ...$schedule]);

        $qrSet = QrSet::query()->create(['code' => 'QR-PATROLI', 'token_prefix' => 'PATROLI', 'is_active' => true]);
        $stickers = [
            'CHECKIN', 'STANDBY', 'PATROL_1_A', 'PATROL_1_B', 'PATROL_1_C',
            'PATROL_2_A', 'PATROL_2_B', 'PATROL_2_C', 'CHECKOUT',
        ];

        foreach ($stickers as $sticker) {
            $qrSet->points()->create(['point_type' => $sticker, 'token' => 'TOKEN-'.$sticker]);
        }

        return $satpam;
    }
}
