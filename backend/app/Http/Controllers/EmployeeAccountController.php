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
    public function index(): View
    {
        $accounts = User::query()
            ->with('doctor:id,user_id,name')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, ['id', 'name', 'username', 'email', 'role', 'is_active']);
        $roles = $this->employeeRoles();

        return view('master.employee_accounts', compact('accounts', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower($request->input('username'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'bail', 'required', 'string', 'max:255', 'regex:/\A[a-z0-9._-]+\z/',
                Rule::notIn(User::DEMO_USERNAMES), Rule::unique(User::class),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', 'string', Rule::in(array_keys($this->employeeRoles()))],
            'password' => ['bail', 'required', 'string', 'min:12', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.not_in' => 'Username ini dicadangkan untuk akun simulasi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'role.in' => 'Pilih peran pegawai yang tersedia.',
            'password.min' => 'Kata sandi harus memiliki minimal 12 karakter.',
            'password.regex' => 'Kata sandi harus paling banyak 72 byte dan tidak boleh mengandung karakter NUL.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        try {
            User::query()->create($validated + ['is_active' => true]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username atau email sudah digunakan.']);
        }

        return redirect()->route('master.employee-accounts.index')
            ->with('success', "Akun {$validated['username']} berhasil dibuat.");
    }

    private function employeeRoles(): array
    {
        return Arr::except(User::ROLE_LABELS, ['admin']);
    }
}
