<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_user_management_index(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee('Daftar Pengguna');
    }

    public function test_satpam_cannot_access_user_management_index(): void
    {
        $satpamRole = Role::query()->create([
            'name' => 'satpam',
            'display_name' => 'Satpam',
        ]);

        /** @var User $satpam */
        $satpam = User::factory()->create();
        $satpam->addRole($satpamRole);

        $response = $this->actingAs($satpam)->get(route('users.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_store_user_with_role(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        Role::query()->create([
            'name' => 'supervisor',
            'display_name' => 'Supervisor',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Operator Baru',
            'email' => 'operator@example.com',
            'password' => 'password123',
            'role' => 'supervisor',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('toast.message', 'Pengguna berhasil ditambahkan.');

        $user = User::query()->where('email', 'operator@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('supervisor'));
    }

    public function test_admin_can_update_user_and_change_role(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        $supervisorRole = Role::query()->create([
            'name' => 'supervisor',
            'display_name' => 'Supervisor',
        ]);

        $satpamRole = Role::query()->create([
            'name' => 'satpam',
            'display_name' => 'Satpam',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        /** @var User $target */
        $target = User::factory()->create([
            'name' => 'User Lama',
            'email' => 'old@example.com',
        ]);
        $target->addRole($satpamRole);

        $response = $this->actingAs($admin)->put(route('users.update', $target), [
            'name' => 'User Baru',
            'email' => 'new@example.com',
            'password' => '',
            'role' => 'supervisor',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('toast.message', 'Data pengguna berhasil diperbarui.');

        $target->refresh();

        $this->assertSame('User Baru', $target->name);
        $this->assertSame('new@example.com', $target->email);
        $this->assertTrue($target->hasRole('supervisor'));
        $this->assertFalse($target->hasRole('satpam'));
    }

    public function test_supervisor_cannot_promote_self_to_admin(): void
    {
        $supervisor = $this->createUserWithRole('supervisor');
        $this->createUserWithRole('admin');

        $this->actingAs($supervisor)->put(route('users.update', $supervisor), [
            'name' => $supervisor->name,
            'email' => $supervisor->email,
            'role' => 'admin',
        ])->assertSessionHasErrors(['role' => 'Hanya admin yang dapat memberikan role Admin.']);

        $this->assertFalse(User::query()->findOrFail($supervisor->id)->hasRole('admin'));
    }

    public function test_supervisor_cannot_create_admin(): void
    {
        $supervisor = $this->createUserWithRole('supervisor');
        $this->createUserWithRole('admin');

        $this->actingAs($supervisor)->post(route('users.store'), [
            'name' => 'Admin Gelap',
            'email' => 'gelap@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors(['role' => 'Hanya admin yang dapat memberikan role Admin.']);

        $this->assertDatabaseMissing('users', ['email' => 'gelap@example.com']);
    }

    public function test_supervisor_cannot_edit_admin_account(): void
    {
        $supervisor = $this->createUserWithRole('supervisor');
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($supervisor)->get(route('users.edit', $admin))->assertForbidden();
        $this->actingAs($supervisor)->put(route('users.update', $admin), [
            'name' => 'Diubah',
            'email' => $admin->email,
            'password' => 'password-baru',
            'role' => 'supervisor',
        ])->assertForbidden();

        $this->assertSame($admin->name, $admin->fresh()->name);
        $this->assertSame($admin->password, $admin->fresh()->password);
        $this->assertTrue(User::query()->findOrFail($admin->id)->hasRole('admin'));
    }

    public function test_supervisor_can_still_update_satpam(): void
    {
        $supervisor = $this->createUserWithRole('supervisor');
        $satpam = $this->createUserWithRole('satpam');

        $this->actingAs($supervisor)->put(route('users.update', $satpam), [
            'name' => 'Satpam Baru',
            'email' => $satpam->email,
            'role' => 'satpam',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('Satpam Baru', $satpam->fresh()->name);
    }

    public function test_only_admin_sees_admin_role_option(): void
    {
        $supervisor = $this->createUserWithRole('supervisor');
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($supervisor)->get(route('users.create'))->assertDontSee('value="admin"', false);
        $this->actingAs($admin)->get(route('users.create'))->assertSee('value="admin"', false);
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
