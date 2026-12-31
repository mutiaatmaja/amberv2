<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\CleaningSchedule;
use App\Models\QrSet;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GpsRadiusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10 08:05:00');
    }

    #[TestWith(['satpam'])]
    #[TestWith(['kebersihan'])]
    public function test_checkin_outside_radius_is_rejected_and_logged(string $role): void
    {
        $this->limitRadius();

        // 0,01 derajat lintang setara sekitar 1.112 meter.
        $this->checkin($role, -6.21, 106.8)
            ->assertSessionHas('toast.type', 'error')
            ->assertSessionHas('toast.message', 'Anda berada 1.112 m dari lokasi kerja, maksimal 100 m.');

        $this->assertDatabaseCount('attendance_cycles', 0);
        $this->assertDatabaseHas('attendance_logs', ['status' => 'rejected', 'reason' => 'outside_radius', 'latitude' => -6.21]);
    }

    #[TestWith(['satpam'])]
    #[TestWith(['kebersihan'])]
    public function test_checkin_inside_radius_is_accepted(string $role): void
    {
        $this->limitRadius();

        $this->checkin($role, -6.2008, 106.8)->assertSessionHas('toast.type', 'success');

        $this->assertDatabaseCount('attendance_cycles', 1);
    }

    public function test_distance_is_ignored_when_radius_limit_is_off(): void
    {
        $this->limitRadius(['limit_gps_radius' => false]);

        $this->checkin('satpam', -7.5, 110.0)->assertSessionHas('toast.type', 'success');
    }

    public function test_scan_without_location_is_rejected_when_radius_limit_is_on(): void
    {
        $this->limitRadius(['require_gps' => false]);

        $this->checkin('satpam', null, null)->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('attendance_logs', 0);
    }

    public function test_admin_can_enable_radius_limit(): void
    {
        $this->updateSettings([])->assertSessionHasNoErrors()->assertRedirect(route('settings.edit'));

        $settings = AppSetting::current();
        $this->assertTrue($settings->limit_gps_radius);
        $this->assertSame(-6.2, $settings->work_latitude);
        $this->assertSame(106.8, $settings->work_longitude);
        $this->assertSame(150, $settings->gps_radius_meters);
    }

    #[TestWith([['require_gps' => '0'], 'limit_gps_radius', 'Batasi Radius GPS hanya bisa aktif jika Wajib GPS juga aktif.'])]
    #[TestWith([['work_latitude' => ''], 'work_latitude', 'Latitude lokasi kerja wajib diisi.'])]
    #[TestWith([['work_longitude' => '181'], 'work_longitude', 'Longitude lokasi kerja harus bernilai antara -180 sampai 180.'])]
    #[TestWith([['gps_radius_meters' => '49'], 'gps_radius_meters', 'Radius GPS minimal bernilai 50.'])]
    public function test_invalid_radius_settings_are_rejected(array $overrides, string $field, string $message): void
    {
        $this->updateSettings($overrides)->assertSessionHasErrors([$field => $message]);

        $this->assertFalse(AppSetting::current()->limit_gps_radius);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function limitRadius(array $overrides = []): void
    {
        AppSetting::current()->update([
            'require_gps' => true,
            'limit_gps_radius' => true,
            'work_latitude' => -6.2,
            'work_longitude' => 106.8,
            'gps_radius_meters' => 100,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function updateSettings(array $overrides): TestResponse
    {
        return $this->actingAs($this->createUserWithRole('admin'))->put(route('settings.update'), [
            'early_tolerance_minutes' => '30',
            'late_tolerance_minutes' => '30',
            'auto_checkout_grace_minutes' => '30',
            'require_gps' => '1',
            'show_map' => '1',
            'limit_gps_radius' => '1',
            'work_latitude' => '-6.2',
            'work_longitude' => '106.8',
            'gps_radius_meters' => '150',
            ...$overrides,
        ]);
    }

    private function checkin(string $role, ?float $latitude, ?float $longitude): TestResponse
    {
        $user = $this->createUserWithRole($role);
        $isSatpam = $role === 'satpam';

        if ($isSatpam) {
            Schedule::query()->create([
                'user_id' => $user->id,
                'checkin_time' => '08:00',
                'standby_1_time' => '09:00',
                'patrol_1_time' => '10:00',
                'standby_2_time' => '13:00',
                'patrol_2_time' => '14:00',
                'standby_3_time' => '15:00',
                'checkout_time' => '17:00',
            ]);
        } else {
            CleaningSchedule::query()->create([
                'user_id' => $user->id,
                'checkin_time' => '08:00',
                'break_in_time' => '12:00',
                'break_out_time' => '13:00',
                'checkout_time' => '17:00',
            ]);
        }

        $pointType = $isSatpam ? 'CHECKIN' : 'CLEANING_CHECKIN';
        QrSet::query()->create(['code' => 'QR-RADIUS', 'token_prefix' => 'RADIUS', 'is_active' => true])
            ->points()->create(['point_type' => $pointType, 'token' => 'TOKEN-RADIUS']);

        return $this->actingAs($user)->post(
            route($isSatpam ? 'attendance.store' : 'cleaning-attendance.store', ['token' => 'TOKEN-RADIUS', 'pointType' => $pointType]),
            ['latitude' => $latitude, 'longitude' => $longitude],
        );
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
