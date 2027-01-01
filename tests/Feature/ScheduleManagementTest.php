<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_schedule_index(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        $response = $this->actingAs($admin)->get(route('schedules.index'));

        $response->assertOk();
        $response->assertSee('Daftar Jadwal Satpam');
    }

    public function test_satpam_cannot_access_schedule_index(): void
    {
        $satpamRole = Role::query()->create([
            'name' => 'satpam',
            'display_name' => 'Satpam',
        ]);

        /** @var User $satpam */
        $satpam = User::factory()->create();
        $satpam->addRole($satpamRole);

        $response = $this->actingAs($satpam)->get(route('schedules.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_store_schedule_for_satpam(): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();

        $response = $this->actingAs($admin)->post(route('schedules.store'), [
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'standby_3_time' => '15:00',
            'checkout_time' => '17:00',
        ]);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHas('toast.message', 'Jadwal satpam berhasil ditambahkan.');

        $this->assertDatabaseHas('schedules', [
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'standby_3_time' => '15:00',
            'checkout_time' => '17:00',
        ]);
    }

    public function test_admin_can_update_schedule(): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();

        $schedule = Schedule::query()->create([
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'checkout_time' => '17:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'standby_3_time' => '15:00',
        ]);

        $response = $this->actingAs($admin)->put(route('schedules.update', $schedule), [
            'user_id' => $satpam->id,
            'checkin_time' => '08:30',
            'standby_1_time' => '09:30',
            'patrol_1_time' => '10:30',
            'standby_2_time' => '13:30',
            'patrol_2_time' => '14:30',
            'standby_3_time' => '15:30',
            'checkout_time' => '17:30',
        ]);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHas('toast.message', 'Jadwal satpam berhasil diperbarui.');

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'checkin_time' => '08:30',
            'checkout_time' => '17:30',
            'standby_1_time' => '09:30',
            'patrol_1_time' => '10:30',
            'standby_2_time' => '13:30',
            'patrol_2_time' => '14:30',
            'standby_3_time' => '15:30',
        ]);
    }

    public function test_admin_can_store_schedule_for_overnight_shift(): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();

        $response = $this->actingAs($admin)->post(route('schedules.store'), [
            'user_id' => $satpam->id,
            'checkin_time' => '18:00',
            'standby_1_time' => '23:00',
            'patrol_1_time' => '23:30',
            'standby_2_time' => '01:00',
            'patrol_2_time' => '01:30',
            'standby_3_time' => '02:30',
            'checkout_time' => '04:00',
        ]);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schedules', [
            'user_id' => $satpam->id,
            'checkin_time' => '18:00',
            'checkout_time' => '04:00',
            'standby_1_time' => '23:00',
            'patrol_1_time' => '23:30',
            'standby_2_time' => '01:00',
            'patrol_2_time' => '01:30',
            'standby_3_time' => '02:30',
        ]);
    }

    public function test_admin_can_update_schedule_to_overnight_shift(): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();

        $schedule = Schedule::query()->create([
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'checkout_time' => '17:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'standby_3_time' => '15:00',
        ]);

        $response = $this->actingAs($admin)->put(route('schedules.update', $schedule), [
            'user_id' => $satpam->id,
            'checkin_time' => '06:00',
            'standby_1_time' => '10:00',
            'patrol_1_time' => '12:00',
            'standby_2_time' => '20:00',
            'patrol_2_time' => '00:30',
            'standby_3_time' => '01:30',
            'checkout_time' => '02:00',
        ]);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'checkin_time' => '06:00',
            'checkout_time' => '02:00',
            'patrol_2_time' => '00:30',
        ]);
    }

    #[TestWith([['patrol_1_time' => '14:00'], 'standby_2_time', 'Standby 2'])]
    #[TestWith([['standby_3_time' => '17:30'], 'checkout_time', 'Checkout'])]
    #[TestWith([['checkout_time' => '08:00'], 'checkout_time', 'Checkout'])]
    public function test_schedule_with_sessions_out_of_order_is_rejected(array $overrides, string $field, string $label): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();

        $this->actingAs($admin)->post(route('schedules.store'), [
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'standby_3_time' => '15:00',
            'checkout_time' => '17:00',
            ...$overrides,
        ])->assertSessionHasErrors([
            $field => "Jam {$label} tidak sesuai urutan. Urutannya: Checkin, Standby 1, Patroli 1, Standby 2, Patroli 2, Standby 3, Checkout.",
        ]);

        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_edit_form_leaves_missing_standby_3_time_empty(): void
    {
        [$admin, $satpam] = $this->createAdminAndSatpam();
        $schedule = Schedule::query()->create([
            'user_id' => $satpam->id,
            'checkin_time' => '08:00',
            'standby_1_time' => '09:00',
            'patrol_1_time' => '10:00',
            'standby_2_time' => '13:00',
            'patrol_2_time' => '14:00',
            'checkout_time' => '17:00',
        ]);

        $this->actingAs($admin)->get(route('schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('name="standby_3_time" type="time" value=""', false)
            ->assertSee('name="patrol_2_time" type="time" value="14:00"', false);
    }

    public function test_updating_a_schedule_never_changes_its_owner(): void
    {
        [$admin, $owner] = $this->createAdminAndSatpam();
        $other = User::factory()->create();
        $other->addRole('satpam');
        $times = ['checkin_time' => '08:00', 'standby_1_time' => '09:00', 'patrol_1_time' => '10:00', 'standby_2_time' => '13:00', 'patrol_2_time' => '14:00', 'standby_3_time' => '15:00', 'checkout_time' => '17:00'];
        $schedule = Schedule::query()->create(['user_id' => $owner->id, ...$times]);

        $this->actingAs($admin)->get(route('schedules.edit', $schedule))
            ->assertOk()
            ->assertSee($owner->email)
            ->assertDontSee('name="user_id"', false)
            ->assertDontSee($other->email);

        $this->actingAs($admin)->put(route('schedules.update', $schedule), [
            'user_id' => $other->id,
            ...$times,
            'checkin_time' => '06:30',
        ])->assertSessionHasNoErrors();

        $schedule->refresh();
        $this->assertSame($owner->id, (int) $schedule->user_id);
        $this->assertSame('06:30', substr($schedule->checkin_time, 0, 5));
    }

    public function test_create_form_only_offers_staff_without_a_schedule(): void
    {
        [$admin, $scheduled] = $this->createAdminAndSatpam();
        Schedule::query()->create(['user_id' => $scheduled->id, ...['checkin_time' => '08:00', 'standby_1_time' => '09:00', 'patrol_1_time' => '10:00', 'standby_2_time' => '13:00', 'patrol_2_time' => '14:00', 'standby_3_time' => '15:00', 'checkout_time' => '17:00']]);

        $this->actingAs($admin)->get(route('schedules.create'))
            ->assertOk()
            ->assertSee('Tidak ada satpam yang belum punya jadwal')
            ->assertDontSee('name="user_id"', false);

        $unscheduled = User::factory()->create();
        $unscheduled->addRole('satpam');

        $this->actingAs($admin)->get(route('schedules.create'))
            ->assertOk()
            ->assertSee($unscheduled->email)
            ->assertDontSee($scheduled->email);
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function createAdminAndSatpam(): array
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        $satpamRole = Role::query()->create([
            'name' => 'satpam',
            'display_name' => 'Satpam',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        /** @var User $satpam */
        $satpam = User::factory()->create();
        $satpam->addRole($satpamRole);

        return [$admin, $satpam];
    }
}
