<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->put(route('account.email.update'))->assertRedirect(route('login'));
    }

    #[DataProvider('managerRoles')]
    public function test_manager_can_update_own_email_with_current_password(string $role): void
    {
        $user = $this->createUserWithRole($role);

        $this->actingAs($user)->get(route('account.edit'))->assertOk()->assertSee('Simpan Email');

        $this->actingAs($user)->put(route('account.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'password',
        ])->assertRedirect(route('account.edit'))->assertSessionHas('toast.type', 'success');

        $this->assertSame('baru@example.com', $user->refresh()->email);
    }

    public function test_email_is_unchanged_when_current_password_is_wrong(): void
    {
        $user = $this->createUserWithRole('admin');
        $originalEmail = $user->email;

        $this->actingAs($user)->put(route('account.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'salah',
        ])->assertSessionHasErrorsIn('updateEmail', ['current_password']);

        $this->assertSame($originalEmail, $user->refresh()->email);
    }

    public function test_email_used_by_another_account_is_rejected(): void
    {
        $user = $this->createUserWithRole('admin');
        User::factory()->create(['email' => 'terpakai@example.com']);

        $this->actingAs($user)->put(route('account.email.update'), [
            'email' => 'terpakai@example.com',
            'current_password' => 'password',
        ])->assertSessionHasErrorsIn('updateEmail', ['email']);
    }

    #[DataProvider('fieldOfficerRoles')]
    public function test_field_officer_can_change_password_but_not_email(string $role): void
    {
        $user = $this->createUserWithRole($role);
        $originalEmail = $user->email;

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Simpan Password')
            ->assertDontSee('Simpan Email');

        $this->actingAs($user)->put(route('account.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'password',
        ])->assertForbidden();

        $this->actingAs($user)->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame($originalEmail, $user->email);
        $this->assertTrue(Hash::check('password-baru-123', $user->password));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function managerRoles(): array
    {
        return ['admin' => ['admin'], 'supervisor' => ['supervisor']];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fieldOfficerRoles(): array
    {
        return ['satpam' => ['satpam'], 'kebersihan' => ['kebersihan']];
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
