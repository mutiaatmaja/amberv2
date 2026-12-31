<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AttendanceCycle;
use App\Models\CleaningSchedule;
use App\Models\QrSet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CleaningAttendanceScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-09-01 08:05:00');
    }

    /**
     * @return array{admin: User, cleaning: User}
     */
    private function seedUsersWithRoles(): array
    {
        $adminRole = Role::query()->firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Admin'],
        );

        $cleaningRole = Role::query()->firstOrCreate(
            ['name' => 'kebersihan'],
            ['display_name' => 'Kebersihan'],
        );

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        /** @var User $cleaning */
        $cleaning = User::factory()->create();
        $cleaning->addRole($cleaningRole);

        CleaningSchedule::query()->create([
            'user_id' => $cleaning->id,
            'checkin_time' => '08:00',
            'break_in_time' => '12:00',
            'break_out_time' => '13:00',
            'checkout_time' => '17:00',
        ]);

        return [
            'admin' => $admin,
            'cleaning' => $cleaning,
        ];
    }

    private function createActiveCheckinPoint(): array
    {
        $qrSet = QrSet::query()->create([
            'code' => 'QR-CLEANING-001',
            'token_prefix' => 'TOKENPREFIXCLEANING001',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $point = $qrSet->points()->create([
            'point_type' => 'CLEANING_CHECKIN',
            'token' => 'CLEANINGCHECKINTOKEN1234567890ABCDEF1234567890ABCD',
        ]);

        return [
            'set' => $qrSet,
            'point' => $point,
        ];
    }

    private function createActiveBreakInPoint(): array
    {
        $qrSet = QrSet::query()->create([
            'code' => 'QR-CLEANING-BREAK-IN',
            'token_prefix' => 'TOKENPREFIXCLEANINGBREAKIN',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $point = $qrSet->points()->create([
            'point_type' => 'CLEANING_BREAK_IN',
            'token' => 'CLEANINGBREAKINTOKEN1234567890ABCDEF1234567890ABCD',
        ]);

        return [
            'set' => $qrSet,
            'point' => $point,
        ];
    }

    public function test_cleaning_staff_can_open_scan_page(): void
    {
        $users = $this->seedUsersWithRoles();
        $point = $this->createActiveCheckinPoint();

        $response = $this->actingAs($users['cleaning'])->get(route('cleaning-attendance.scan', [
            'token' => $point['point']->token,
            'pointType' => 'CLEANING_CHECKIN',
        ]));

        $response->assertOk();
        $response->assertSee('CATAT ABSEN');
        $response->assertSee('Absensi Kebersihan');
    }

    public function test_cleaning_scan_stores_latitude_and_longitude(): void
    {
        $users = $this->seedUsersWithRoles();
        $point = $this->createActiveCheckinPoint();

        AppSetting::current()->update([
            'require_gps' => true,
            'show_map' => true,
        ]);

        $response = $this->actingAs($users['cleaning'])->post(route('cleaning-attendance.store', [
            'token' => $point['point']->token,
            'pointType' => 'CLEANING_CHECKIN',
        ]), [
            'latitude' => -6.2012001,
            'longitude' => 106.8163012,
        ]);

        $response->assertRedirect(route('cleaning-attendance.scan', [
            'token' => $point['point']->token,
            'pointType' => 'CLEANING_CHECKIN',
        ]));

        $this->assertDatabaseHas('attendance_logs', [
            'user_id' => $users['cleaning']->id,
            'point_type' => 'CLEANING_CHECKIN',
            'status' => 'accepted',
            'latitude' => -6.2012001,
            'longitude' => 106.8163012,
        ]);
    }

    public function test_cleaning_break_in_is_accepted_while_still_in_the_same_session(): void
    {
        $users = $this->seedUsersWithRoles();
        $checkinPoint = $this->createActiveCheckinPoint();
        $breakInPoint = $this->createActiveBreakInPoint();

        $this->actingAs($users['cleaning'])->post(route('cleaning-attendance.store', [
            'token' => $checkinPoint['point']->token,
            'pointType' => 'CLEANING_CHECKIN',
        ]), [
            'latitude' => -6.2012001,
            'longitude' => 106.8163012,
        ]);

        $this->travelTo('2026-09-01 12:10:00');

        $response = $this->actingAs($users['cleaning'])->post(route('cleaning-attendance.store', [
            'token' => $breakInPoint['point']->token,
            'pointType' => 'CLEANING_BREAK_IN',
        ]), [
            'latitude' => -6.2012001,
            'longitude' => 106.8163012,
        ]);

        $response->assertRedirect(route('cleaning-attendance.scan', [
            'token' => $breakInPoint['point']->token,
            'pointType' => 'CLEANING_BREAK_IN',
        ]));
        $response->assertSessionHas('toast.type', 'success');

        $this->assertDatabaseHas('attendance_logs', [
            'user_id' => $users['cleaning']->id,
            'point_type' => 'CLEANING_BREAK_IN',
            'status' => 'accepted',
        ]);
    }

    public function test_late_night_cleaning_checkin_after_midnight_belongs_to_previous_day(): void
    {
        $cleaning = $this->seedUsersWithRoles()['cleaning'];
        $cleaning->cleaningSchedule->update([
            'checkin_time' => '20:00',
            'break_in_time' => '00:30',
            'break_out_time' => '01:00',
            'checkout_time' => '05:00',
        ]);
        $token = $this->createActiveCheckinPoint()['point']->token;

        $this->travelTo('2026-12-11 00:15:00');
        $this->scanCheckin($cleaning, $token)->assertSessionHas('toast.type', 'success');

        $cycle = AttendanceCycle::query()->sole();
        $this->assertSame('2026-12-10', $cycle->cycle_date->toDateString());
        $this->assertSame('2026-12-11 05:00:00', $cycle->expected_end_at->toDateTimeString());

        $dashboard = $this->actingAs($cleaning->fresh())->get(route('dashboard'))->assertOk();
        $this->assertSame('Terlambat', $dashboard->viewData('todayProcessRows')->first()['status']['label']);
        $this->assertSame('1 kali', $dashboard->viewData('summaryCards')[2]['value']);
    }

    public function test_cleaning_checkin_is_rejected_once_shift_has_ended(): void
    {
        $cleaning = $this->seedUsersWithRoles()['cleaning'];
        $token = $this->createActiveCheckinPoint()['point']->token;

        $this->travelTo('2026-09-01 17:00:00');
        $this->scanCheckin($cleaning, $token)->assertSessionHas('toast.type', 'error');

        $this->assertDatabaseCount('attendance_cycles', 0);
        $this->assertDatabaseHas('attendance_logs', ['status' => 'rejected', 'reason' => 'shift_ended']);
        $this->get(route('cleaning-attendance.scan', ['token' => $token, 'pointType' => 'CLEANING_CHECKIN']))
            ->assertSee('Shift Anda Sudah Selesai');
    }

    public function test_second_cleaning_checkin_in_a_finished_shift_is_rejected(): void
    {
        $cleaning = $this->seedUsersWithRoles()['cleaning'];
        $token = $this->createActiveCheckinPoint()['point']->token;

        $this->scanCheckin($cleaning, $token);
        AttendanceCycle::query()->sole()->update(['status' => AttendanceCycle::STATUS_CLOSED]);

        $this->travelTo('2026-09-01 16:45:00');
        $this->scanCheckin($cleaning, $token)->assertSessionHas('toast.type', 'error');

        $this->assertDatabaseCount('attendance_cycles', 1);
        $this->assertDatabaseHas('attendance_logs', ['status' => 'rejected', 'reason' => 'shift_already_recorded']);
    }

    private function scanCheckin(User $cleaning, string $token): TestResponse
    {
        return $this->actingAs($cleaning)->post(route('cleaning-attendance.store', [
            'token' => $token,
            'pointType' => 'CLEANING_CHECKIN',
        ]), ['latitude' => -6.2, 'longitude' => 106.8]);
    }

    public function test_admin_cannot_access_cleaning_scan_route(): void
    {
        $users = $this->seedUsersWithRoles();
        $point = $this->createActiveCheckinPoint();

        $response = $this->actingAs($users['admin'])->get(route('cleaning-attendance.scan', [
            'token' => $point['point']->token,
            'pointType' => 'CLEANING_CHECKIN',
        ]));

        $response->assertForbidden();
    }
}
