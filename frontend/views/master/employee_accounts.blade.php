@extends('layouts.app')

@section('title', 'Akun Pegawai')
@section('page_title', 'Akun Pegawai')

@section('content')
    @php($fieldClass = 'w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 mb-4">
                <h2 class="text-sm font-semibold text-slate-900">{{ $editAccount ? 'Edit Akun Pegawai' : 'Tambah Akun Pegawai' }}</h2>
                @if($editAccount)
                    <a href="{{ route('master.employee-accounts.index', ['page' => $accounts->currentPage()]) }}" class="text-xs text-slate-500 hover:text-slate-800">Batal</a>
                @endif
            </div>
            <form method="POST" action="{{ $editAccount ? route('master.employee-accounts.update', $editAccount) : route('master.employee-accounts.store') }}" class="space-y-3.5" autocomplete="off">
                @csrf
                @if($editAccount)
                    @method('PUT')
                @endif

                <div>
                    <label for="employee_name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input id="employee_name" name="name" value="{{ old('name', $editAccount?->name) }}" maxlength="255" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_username" class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                    <input id="employee_username" name="username" value="{{ old('username', $editAccount?->username) }}" maxlength="255" required autocapitalize="none" spellcheck="false" class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" id="employee_email" name="email" value="{{ old('email', $editAccount?->email) }}" maxlength="255" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="employee_role" class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                    <select id="employee_role" name="role" required class="{{ $fieldClass }}">
                        <option value="">Pilih peran pegawai</option>
                        @foreach($roles as $role => $label)
                            <option value="{{ $role }}" @selected(old('role', $editAccount?->role) === $role)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if($editAccount)
                    <div>
                        <label for="employee_status" class="block text-xs font-semibold text-slate-700 mb-1">Status Login</label>
                        <select id="employee_status" name="is_active" required class="{{ $fieldClass }}">
                            @if($editAccount->role === 'admin')
                                <option value="{{ (int) $editAccount->is_active }}">{{ $editAccount->is_active ? 'Aktif' : 'Nonaktif' }}</option>
                            @else
                                <option value="1" @selected((string) old('is_active', (int) $editAccount->is_active) === '1')>Aktif</option>
                                <option value="0" @selected((string) old('is_active', (int) $editAccount->is_active) === '0')>Nonaktif</option>
                            @endif
                        </select>
                    </div>
                @endif

                <div>
                    <label for="employee_password" class="block text-xs font-semibold text-slate-700 mb-1">{{ $editAccount ? 'Kata Sandi Baru' : 'Kata Sandi' }}</label>
                    <input type="password" id="employee_password" name="password" minlength="12" maxlength="72" autocomplete="new-password" @required(!$editAccount) aria-describedby="employee_password_hint" class="{{ $fieldClass }}">
                    <p id="employee_password_hint" class="mt-1 text-xs text-slate-500">{{ $editAccount ? 'Kosongkan untuk tetap memakai kata sandi lama. Minimal 12 karakter jika diisi.' : 'Minimal 12 karakter.' }}</p>
                </div>

                <div>
                    <label for="employee_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                    <input type="password" id="employee_password_confirmation" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" @required(!$editAccount) class="{{ $fieldClass }}">
                </div>

                <button type="submit" class="w-full px-4 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-medium cursor-pointer">
                    {{ $editAccount ? 'Simpan Perubahan' : 'Buat Akun' }}
                </button>
            </form>

            @if($editAccount && $editAccount->role !== 'admin')
                <div class="mt-4 border-t border-slate-200 pt-4">
                    <button type="button" aria-haspopup="dialog" aria-controls="delete-employee-account"
                        onclick="document.getElementById('delete-employee-account').showModal()"
                        class="w-full rounded border border-rose-200 px-4 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                        Hapus Akun
                    </button>
                </div>

                <dialog id="delete-employee-account" aria-labelledby="delete-account-title" aria-describedby="delete-account-description"
                    class="m-auto w-11/12 max-w-md rounded-lg border border-slate-200 bg-white p-5 shadow-lg backdrop:bg-slate-900/50">
                    <h2 id="delete-account-title" class="text-sm font-semibold text-slate-900">Hapus akun {{ $editAccount->username }}?</h2>
                    <p id="delete-account-description" class="mt-2 text-xs leading-relaxed text-slate-600">
                        Akun akan dihapus permanen. Tautan akun ke profil dokter dan riwayat layanan akan dilepas jika ada.
                    </p>
                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <form method="dialog">
                            <button type="submit" autofocus class="rounded border border-slate-300 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Batal
                            </button>
                        </form>
                        <form method="POST" action="{{ route('master.employee-accounts.destroy', $editAccount) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded bg-rose-700 px-4 py-2 text-xs font-medium text-white hover:bg-rose-800 cursor-pointer">
                                Hapus Akun
                            </button>
                        </form>
                    </div>
                </dialog>
            @endif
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
                            <th scope="col" class="px-3 py-3">Status Login</th>
                            <th scope="col" class="px-3 py-3">Profil Dokter</th>
                            <th scope="col" class="px-3 py-3">Aksi</th>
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
                                        <a href="{{ route('master.doctors.index', ['edit' => $account->doctor->id]) }}" aria-label="Lihat profil {{ $account->doctor->name }}" class="font-medium text-teal-700 hover:underline">
                                            {{ $account->name === $account->doctor->name ? 'Lihat profil' : $account->doctor->name }}
                                        </a>
                                    @elseif($account->role === 'dokter')
                                        <a href="{{ route('master.doctors.index') }}" class="font-medium text-teal-700 hover:underline">Tautkan profil</a>
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <a href="{{ route('master.employee-accounts.index', ['edit' => $account->id, 'page' => $accounts->currentPage()]) }}"
                                        aria-label="Edit akun {{ $account->name }}" class="font-medium text-teal-700 hover:underline">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada akun pegawai.</td>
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
