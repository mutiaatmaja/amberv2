<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_user_form_shows_indonesian_messages(): void
    {
        $this->actingAs($this->createAdmin())->post(route('users.store'), [])->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Email wajib diisi.',
            'password' => 'Password wajib diisi.',
            'role' => 'Role wajib diisi.',
        ]);
    }

    public function test_invalid_user_form_shows_indonesian_messages(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Baru',
            'email' => $admin->email,
            'password' => 'pendek',
            'role' => 'tidak-ada',
        ])->assertSessionHasErrors([
            'email' => 'Email sudah digunakan.',
            'password' => 'Password minimal 8 karakter.',
            'role' => 'Role yang dipilih tidak ditemukan.',
        ]);
    }

    public function test_empty_schedule_form_names_each_time_field(): void
    {
        $this->actingAs($this->createAdmin())->post(route('schedules.store'), [])->assertSessionHasErrors([
            'user_id' => 'Petugas wajib diisi.',
            'standby_3_time' => 'Jam standby 3 wajib diisi.',
        ]);
    }

    private function createAdmin(): User
    {
        $role = Role::query()->create(['name' => 'admin', 'display_name' => 'Admin']);
        $admin = User::factory()->create();
        $admin->addRole($role);

        return $admin;
    }
}
