<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeAccountModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_doctor_and_other_employee_accounts(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->get(route('master.employee-accounts.index'))
            ->assertOk()->assertSee('Tambah Akun Pegawai');

        $this->post(route('master.employee-accounts.store'), $this->accountDetails())
            ->assertRedirect(route('master.employee-accounts.index'))
            ->assertSessionHas('success');

        $doctor = User::query()->where('username', 'dokter.baru')->firstOrFail();
        $this->assertSame('dokter', $doctor->role);
        $this->assertTrue($doctor->is_active);
        $this->assertTrue(Hash::check($this->accountDetails()['password'], $doctor->password));

        $this->get(route('master.employee-accounts.index'))
            ->assertOk()->assertSee('dokter.baru')->assertSee('Tautkan profil');
        $this->get(route('master.doctors.index'))->assertOk()->assertSee('dokter.baru');

        $this->post(route('master.employee-accounts.store'), array_replace($this->accountDetails(), [
            'username' => 'perawat.baru',
            'email' => 'perawat.baru@example.test',
            'role' => 'perawat',
        ]))->assertRedirect(route('master.employee-accounts.index'));
        $this->assertDatabaseHas('users', ['username' => 'perawat.baru', 'role' => 'perawat']);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.submit'), [
            'login' => 'dokter.baru',
            'password' => $this->accountDetails()['password'],
        ])->assertRedirect(route('emr.index'));
        $this->assertAuthenticatedAs($doctor);
        $this->get(route('master.employee-accounts.index'))->assertForbidden();
    }

    public function test_guest_and_non_admin_cannot_access_employee_account_management(): void
    {
        $this->get(route('master.employee-accounts.index'))->assertRedirect(route('login'));
        $this->post(route('master.employee-accounts.store'), $this->accountDetails())
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->role('perawat')->create());
        $this->get(route('master.employee-accounts.index'))->assertForbidden();
        $this->post(route('master.employee-accounts.store'), $this->accountDetails())->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'dokter.baru']);
    }

    public function test_invalid_accounts_are_rejected_and_passwords_are_not_flashed(): void
    {
        User::factory()->create(['email' => 'dokter.baru@example.test']);

        $this->actingAs(User::factory()->role('admin')->create())
            ->from(route('master.employee-accounts.index'))
            ->post(route('master.employee-accounts.store'), array_replace($this->accountDetails(), [
                'username' => 'DOKTER',
                'role' => 'admin',
                'password_confirmation' => 'konfirmasi-berbeda',
            ]))
            ->assertRedirect(route('master.employee-accounts.index'))
            ->assertSessionHasErrors(['username', 'email', 'role', 'password'])
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertDatabaseMissing('users', ['username' => 'dokter']);
    }

    public function test_login_lists_demo_accounts_only(): void
    {
        User::factory()->role('dokter')->create(['username' => 'dokter.umum']);
        User::factory()->role('dokter')->create(['username' => 'dokter.baru']);

        $this->get(route('login'))->assertOk()->assertSee('dokter.umum')->assertDontSee('dokter.baru');
    }

    private function accountDetails(): array
    {
        return [
            'name' => 'Dokter Pegawai Uji',
            'username' => 'Dokter.Baru',
            'email' => 'dokter.baru@example.test',
            'role' => 'dokter',
            'password' => 'Kata-sandi-uji-2026',
            'password_confirmation' => 'Kata-sandi-uji-2026',
        ];
    }
}
