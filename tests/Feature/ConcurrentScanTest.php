<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ConcurrentScanTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['satpam', 'attendance.store', 'CHECKIN'])]
    #[TestWith(['kebersihan', 'cleaning-attendance.store', 'CLEANING_CHECKIN'])]
    public function test_scan_is_not_processed_while_another_scan_of_the_same_user_is_running(string $role, string $route, string $pointType): void
    {
        $this->freezeTime();
        Sleep::fake(syncWithCarbon: true);
        $user = $this->createUserWithRole($role);
        $runningScan = Cache::lock('attendance-scan:'.$user->id, 30);
        $runningScan->get();

        $this->actingAs($user)->post(route($route, ['token' => 'TOKEN', 'pointType' => $pointType]), ['latitude' => -6.2, 'longitude' => 106.8])
            ->assertRedirect()
            ->assertSessionHas('toast.message', 'Absensi Anda sebelumnya masih diproses. Tunggu sebentar lalu coba lagi.');

        $this->assertDatabaseCount('attendance_logs', 0);
    }

    public function test_lock_is_released_after_scan_and_does_not_block_other_users(): void
    {
        $this->freezeTime();
        Sleep::fake(syncWithCarbon: true);
        $satpam = $this->createUserWithRole('satpam');
        Cache::lock('attendance-scan:'.$this->createUserWithRole('satpam')->id, 30)->get();

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($satpam)->post(
                route('attendance.store', ['token' => 'TOKEN', 'pointType' => 'CHECKIN']),
                ['latitude' => -6.2, 'longitude' => 106.8],
            )->assertSessionHas('toast.message', 'QR tidak valid atau set QR sedang nonaktif.');
        }

        Sleep::assertNeverSlept();
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
