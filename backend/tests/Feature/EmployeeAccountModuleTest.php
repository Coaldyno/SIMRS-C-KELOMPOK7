<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\MasterAndUserSeeder;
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
        $account = User::factory()->create();
        $edit = route('master.employee-accounts.index', ['edit' => $account->id]);
        $update = route('master.employee-accounts.update', $account);
        $delete = route('master.employee-accounts.destroy', $account);

        $this->get(route('master.employee-accounts.index'))->assertRedirect(route('login'));
        $this->post(route('master.employee-accounts.store'), $this->accountDetails())
            ->assertRedirect(route('login'));
        $this->get($edit)->assertRedirect(route('login'));
        $this->put($update, $this->accountDetails())->assertRedirect(route('login'));
        $this->delete($delete)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->role('perawat')->create());
        $this->get(route('master.employee-accounts.index'))->assertForbidden();
        $this->post(route('master.employee-accounts.store'), $this->accountDetails())->assertForbidden();
        $this->get($edit)->assertForbidden();
        $this->put($update, $this->accountDetails())->assertForbidden();
        $this->delete($delete)->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'dokter.baru']);
        $this->assertModelExists($account);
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

    public function test_admin_can_edit_an_employee_with_the_same_username_and_email(): void
    {
        $account = User::factory()->role('dokter')->create(['username' => 'dokter']);
        $edit = route('master.employee-accounts.index', ['edit' => $account->id, 'page' => 1]);
        $update = route('master.employee-accounts.update', $account);

        $this->actingAs(User::factory()->role('admin')->create())
            ->get(route('master.employee-accounts.index'))
            ->assertOk()->assertSee($edit);
        $this->get($edit)->assertOk()->assertSee('Edit Akun Pegawai')->assertSee($update)
            ->assertSee('value="'.$account->email.'"', false)
            ->assertDontSee($account->password);

        $this->put($update, [
            'name' => 'Pegawai Uji Diperbarui',
            'username' => $account->username,
            'email' => $account->email,
            'role' => 'perawat',
            'is_active' => 0,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('master.employee-accounts.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'name' => 'Pegawai Uji Diperbarui',
            'role' => 'perawat',
            'is_active' => false,
        ]);
        $this->assertSame($account->password, $account->fresh()->password);
    }

    public function test_admin_can_replace_an_employee_password_and_login_details(): void
    {
        $account = User::factory()->create();
        $details = $this->accountDetails() + ['is_active' => 1];
        $this->actingAs(User::factory()->role('admin')->create())
            ->put(route('master.employee-accounts.update', $account), $details)
            ->assertRedirect(route('master.employee-accounts.index'));

        $updated = $account->fresh();
        $this->assertSame('dokter.baru', $updated->username);
        $this->assertSame($details['email'], $updated->email);
        $this->assertTrue(Hash::check($details['password'], $updated->password));

        $this->post(route('logout'));
        $this->post(route('login.submit'), ['login' => $updated->username, 'password' => $details['password']])
            ->assertRedirect(route('emr.index'));
        $this->assertAuthenticatedAs($updated);
    }

    public function test_edit_rejects_duplicate_credentials_and_administrator_access_changes(): void
    {
        $account = User::factory()->create();
        $other = User::factory()->create(['username' => 'pegawai.lain']);
        $admin = User::factory()->role('admin')->create(['username' => 'admin']);
        $edit = route('master.employee-accounts.index', ['edit' => $account->id]);

        $this->actingAs($admin)->from($edit)
            ->put(route('master.employee-accounts.update', $account), array_replace($this->accountDetails(), [
                'username' => strtoupper($other->username),
                'email' => $other->email,
                'role' => 'admin',
                'is_active' => 1,
                'password_confirmation' => 'konfirmasi-berbeda',
            ]))
            ->assertRedirect($edit)
            ->assertSessionHasErrors(['username', 'email', 'role', 'password'])
            ->assertSessionMissing('_old_input.password');

        $this->put(route('master.employee-accounts.update', $admin), [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => 0,
        ])->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_delete_an_employee_account_from_edit_without_deleting_the_doctor_profile(): void
    {
        $this->seed(MasterAndUserSeeder::class);
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $account = User::query()->where('username', 'dokter')->firstOrFail();
        $doctor = $account->doctor()->firstOrFail();
        $edit = route('master.employee-accounts.index', ['edit' => $account->id]);
        $delete = route('master.employee-accounts.destroy', $account);

        $this->actingAs($admin)->get($edit)->assertOk()
            ->assertSee('Hapus Akun')
            ->assertSee('Hapus akun dokter?')
            ->assertSee($delete)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->delete($delete)->assertRedirect(route('master.employee-accounts.index'))
            ->assertSessionHas('success', 'Akun dokter berhasil dihapus.');

        $this->assertModelMissing($account);
        $this->assertDatabaseHas(Doctor::class, ['id' => $doctor->id, 'user_id' => null]);
    }

    public function test_administrator_accounts_are_protected_from_deletion(): void
    {
        $admin = User::factory()->role('admin')->create();
        $otherAdmin = User::factory()->role('admin')->create();

        $this->actingAs($admin)->get(route('master.employee-accounts.index', ['edit' => $otherAdmin->id]))
            ->assertOk()->assertDontSee('Hapus Akun');
        $this->delete(route('master.employee-accounts.destroy', $otherAdmin))->assertForbidden();
        $this->delete(route('master.employee-accounts.destroy', $admin))->assertForbidden();

        $this->assertModelExists($otherAdmin);
        $this->assertModelExists($admin);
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
