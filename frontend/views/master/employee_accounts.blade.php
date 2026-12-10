@extends('layouts.app')

@section('title', 'Akun Pegawai')
@section('page_title', 'Akun Pegawai')

@section('content')
    @php($fieldClass = 'w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
            <h2 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3 mb-4">Tambah Akun Pegawai</h2>
            <form method="POST" action="{{ route('master.employee-accounts.store') }}" class="space-y-3.5" autocomplete="off">
                @csrf

                <div>
                    <label for="employee_name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input id="employee_name" name="name" value="{{ old('name') }}" maxlength="255" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_username" class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                    <input id="employee_username" name="username" value="{{ old('username') }}" maxlength="255" required autocapitalize="none" spellcheck="false" class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" id="employee_email" name="email" value="{{ old('email') }}" maxlength="255" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_role" class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                    <select id="employee_role" name="role" required class="{{ $fieldClass }}">
                        <option value="">Pilih peran pegawai</option>
                        @foreach($roles as $role => $label)
                            <option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="employee_password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <input type="password" id="employee_password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="employee_password_hint" class="{{ $fieldClass }}">
                    <p id="employee_password_hint" class="mt-1 text-xs text-slate-500">Minimal 12 karakter.</p>
                </div>

                <div>
                    <label for="employee_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                    <input type="password" id="employee_password_confirmation" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required class="{{ $fieldClass }}">
                </div>

                <button type="submit" class="w-full px-4 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-medium cursor-pointer">
                    Buat Akun
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">Akun Terdaftar</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-3 py-3">Pegawai</th>
                            <th scope="col" class="px-3 py-3">Username</th>
                            <th scope="col" class="px-3 py-3">Peran</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-3 py-3">Profil Dokter</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($accounts as $account)
                            <tr>
                                <td class="px-3 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ $account->name }}</div>
                                    <div class="text-slate-500">{{ $account->email }}</div>
                                </td>
                                <td class="px-3 py-2.5 code-data">{{ $account->username }}</td>
                                <td class="px-3 py-2.5">{{ $account->roleLabel() }}</td>
                                <td class="px-3 py-2.5 {{ $account->is_active ? 'text-emerald-700' : 'text-slate-500' }}">
                                    {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                </td>
                                <td class="px-3 py-2.5">
                                    @if($account->doctor)
                                        <a href="{{ route('master.doctors.index', ['edit' => $account->doctor->id]) }}" class="font-medium text-teal-700 hover:underline">
                                            {{ $account->doctor->name }}
                                        </a>
                                    @elseif($account->role === 'dokter')
                                        <a href="{{ route('master.doctors.index') }}" class="font-medium text-teal-700 hover:underline">Tautkan profil</a>
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-slate-500">Belum ada akun pegawai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($accounts->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">
                    {{ $accounts->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
