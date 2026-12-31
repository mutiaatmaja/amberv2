<?php

namespace Tests\Feature;

use App\Models\AttendanceCycle;
use App\Models\AttendanceLog;
use App\Models\CleaningSchedule;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class NightShiftDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_satpam_dashboard_shows_whole_night_shift_after_midnight(): void
    {
        $satpam = $this->createSatpamOnNightShift();

        $dashboard = $this->dashboardAt($satpam, '2026-12-11 01:30:00');

        $this->assertSame(['20:30', '23:05', '01:10'], $this->scannedTimes($dashboard));
        $dashboard->assertSee('Patroli 1: 1/3 titik');
    }

    public function test_night_shift_is_recapped_on_the_day_it_started(): void
    {
        $satpam = $this->createSatpamOnNightShift();

        $dashboard = $this->dashboardAt($satpam, '2026-12-11 01:30:00');

        $daily = collect($dashboard->viewData('dailyRecapRows'))
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->map(fn (array $row): string => $row['date']->toDateString().': '.$row['total'])
            ->values()
            ->all();

        $this->assertSame(['2026-12-10: 3'], $daily);
        $this->assertSame('1 hari', $dashboard->viewData('summaryCards')[3]['value']);
        $this->assertSame(1, $dashboard->viewData('monthlyRecapRows')[0]['active_days']);
    }

    public function test_finished_night_shift_is_cleared_for_the_next_shift(): void
    {
        $satpam = $this->createSatpamOnNightShift();

        $dashboard = $this->dashboardAt($satpam, '2026-12-11 12:00:00');

        $this->assertSame([], $this->scannedTimes($dashboard));
        $this->assertSame(AttendanceCycle::STATUS_EXPIRED, AttendanceCycle::query()->sole()->status);
    }

    public function test_cleaning_dashboard_shows_whole_night_shift_after_midnight(): void
    {
        $cleaning = $this->createUserWithRole('kebersihan');
        CleaningSchedule::query()->create([
            'user_id' => $cleaning->id,
            'checkin_time' => '20:00',
            'break_in_time' => '00:30',
            'break_out_time' => '01:00',
            'checkout_time' => '05:00',
        ]);
        $this->createOpenCycle($cleaning, '2026-12-11 05:00:00', [
            'CLEANING_CHECKIN' => '2026-12-10 20:00:00',
            'CLEANING_BREAK_IN' => '2026-12-11 00:35:00',
        ]);

        $dashboard = $this->dashboardAt($cleaning, '2026-12-11 00:40:00');

        $this->assertSame(['20:00', '00:35'], $this->scannedTimes($dashboard));
    }

    private function dashboardAt(User $user, string $time): TestResponse
    {
        $this->travelTo($time);

        return $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    /**
     * @return list<string>
     */
    private function scannedTimes(TestResponse $dashboard): array
    {
        return $dashboard->viewData('todayProcessRows')
            ->pluck('scanned_at')
            ->filter()
            ->map->format('H:i')
            ->values()
            ->all();
    }

    private function createSatpamOnNightShift(): User
    {
        $satpam = $this->createUserWithRole('satpam');
        Schedule::query()->create([
            'user_id' => $satpam->id,
            'checkin_time' => '20:30',
            'standby_1_time' => '23:00',
            'patrol_1_time' => '01:00',
            'standby_2_time' => '02:00',
            'patrol_2_time' => '04:00',
            'standby_3_time' => '06:00',
            'checkout_time' => '08:30',
        ]);
        $this->createOpenCycle($satpam, '2026-12-11 08:30:00', [
            'CHECKIN' => '2026-12-10 20:30:00',
            'STANDBY_1' => '2026-12-10 23:05:00',
            'PATROL_1_A' => '2026-12-11 01:10:00',
        ]);

        return $satpam;
    }

    /**
     * @param  array<string, string>  $scans
     */
    private function createOpenCycle(User $user, string $expectedEndAt, array $scans): void
    {
        $cycle = AttendanceCycle::query()->create([
            'user_id' => $user->id,
            'cycle_date' => '2026-12-10',
            'started_at' => reset($scans),
            'expected_end_at' => $expectedEndAt,
            'status' => AttendanceCycle::STATUS_OPEN,
        ]);

        foreach ($scans as $pointType => $scannedAt) {
            AttendanceLog::query()->create([
                'attendance_cycle_id' => $cycle->id,
                'user_id' => $user->id,
                'point_type' => $pointType,
                'token' => 'TOKEN-'.$pointType,
                'scanned_at' => $scannedAt,
                'status' => 'accepted',
            ]);
        }
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
