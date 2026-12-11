<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeAccountController extends Controller
{
    public function index(Request $request): View
    {
        $editAccount = $request->filled('edit')
            ? User::query()->findOrFail($request->integer('edit'))
            : null;
        $accounts = User::query()
            ->with('doctor:id,user_id,name')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, ['id', 'name', 'username', 'email', 'role', 'is_active']);
        $roles = $this->employeeRoles($editAccount);

        return view('master.employee_accounts', compact('accounts', 'roles', 'editAccount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $account = new User(['is_active' => true]);
        $this->saveAccount($account, $this->validateAccount($request));

        return redirect()->route('master.employee-accounts.index')
            ->with('success', "Akun {$account->username} berhasil dibuat.");
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $this->saveAccount($account, $this->validateAccount($request, $account));

        return redirect()->route('master.employee-accounts.index')
            ->with('success', "Akun {$account->username} berhasil diperbarui.");
    }

    public function destroy(User $account): RedirectResponse
    {
        abort_if($account->role === 'admin', 403, 'Akun administrator tidak dapat dihapus dari menu ini.');

        $account->delete();

        return redirect()->route('master.employee-accounts.index')
            ->with('success', "Akun {$account->username} berhasil dihapus.");
    }

    private function validateAccount(Request $request, ?User $account = null): array
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower($request->input('username'))]);
        }

        $usernameUnique = Rule::unique(User::class);
        $emailUnique = Rule::unique(User::class);
        if ($account) {
            $usernameUnique->ignore($account);
            $emailUnique->ignore($account);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'bail', 'required', 'string', 'max:255', 'regex:/\A[a-z0-9._-]+\z/',
                Rule::notIn(array_diff(User::DEMO_USERNAMES, [strtolower($account?->username ?? '')])), $usernameUnique,
            ],
            'email' => ['required', 'email', 'max:255', $emailUnique],
            'role' => ['required', 'string', Rule::in(array_keys($this->employeeRoles($account)))],
            'password' => [
                'bail', $account ? 'nullable' : 'required', 'required_with:password_confirmation',
                'string', 'min:12', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed',
            ],
        ];
        if ($account) {
            $rules['is_active'] = ['required', 'boolean'];
        }

        $validated = $request->validate($rules, [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.not_in' => 'Username ini dicadangkan untuk akun simulasi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'role.in' => 'Pilih peran pegawai yang tersedia.',
            'password.min' => 'Kata sandi harus memiliki minimal 12 karakter.',
            'password.regex' => 'Kata sandi harus paling banyak 72 byte dan tidak boleh mengandung karakter NUL.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($account?->role === 'admin' && (bool) $validated['is_active'] !== $account->is_active) {
            throw ValidationException::withMessages(['is_active' => 'Status akun administrator tidak dapat diubah dari menu ini.']);
        }

        return $validated;
    }

    private function saveAccount(User $account, array $validated): void
    {
        $password = $validated['password'] ?? null;
        unset($validated['password']);
        $account->fill($validated);

        if ($account->isDirty('email')) {
            $account->email_verified_at = null;
        }
        if ($password !== null) {
            $account->password = Hash::make($password);
            $account->setRememberToken(null);
        }

        try {
            $account->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username atau email sudah digunakan.']);
        }
    }

    private function employeeRoles(?User $account = null): array
    {
        if ($account?->role === 'admin') {
            return Arr::only(User::ROLE_LABELS, ['admin']);
        }

        return Arr::except(User::ROLE_LABELS, ['admin']);
    }
}
