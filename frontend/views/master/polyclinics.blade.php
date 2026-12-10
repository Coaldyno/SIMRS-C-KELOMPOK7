@extends('layouts.app')

@section('title', 'Master Poliklinik')
@section('page_title', 'Master Data Poliklinik Rawat Jalan')
@section('page_subtitle', 'Pengelolaan unit poliklinik, kode prefix antrean, lokasi ruang, dan tarif karcis pendaftaran')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Panel Form Tambah / Ubah --}}
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    {{ $editPolyclinic ? 'Ubah Data Poliklinik' : 'Tambah Poliklinik Baru' }}
                </h2>
                @if($editPolyclinic)
                    <a href="{{ route('master.polyclinics.index') }}" class="text-xs text-slate-500 hover:text-slate-800">Batal Ubah</a>
                @endif
            </div>

            <form
                method="POST"
                action="{{ $editPolyclinic ? route('master.polyclinics.update', $editPolyclinic) : route('master.polyclinics.store') }}"
                class="space-y-3.5"
            >
                @csrf
                @if($editPolyclinic)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Poli</label>
                        <input
                            type="text"
                            name="code"
                            value="{{ old('code', $editPolyclinic?->code) }}"
                            required
                            placeholder="POLI-MATA"
                            class="w-full px-3 py-2 text-xs code-data uppercase border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Prefix Antrean</label>
                        <input
                            type="text"
                            name="queue_prefix"
                            value="{{ old('queue_prefix', $editPolyclinic?->queue_prefix) }}"
                            required
                            maxlength="5"
                            placeholder="F"
                            class="w-full px-3 py-2 text-xs code-data uppercase border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Poliklinik</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $editPolyclinic?->name) }}"
                        required
                        placeholder="Poliklinik Mata"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Ruang Pelayanan</label>
                    <input
                        type="text"
                        name="room_location"
                        value="{{ old('room_location', $editPolyclinic?->room_location) }}"
                        placeholder="Lt. 2 Gedung IRJ - R.204"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif Karcis Pendaftaran (Rp)</label>
                    <input
                        type="number"
                        name="registration_fee"
                        value="{{ old('registration_fee', $editPolyclinic ? (int) $editPolyclinic->registration_fee : 25000) }}"
                        min="0"
                        step="500"
                        required
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-700 pt-1">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $editPolyclinic ? $editPolyclinic->is_active : true))
                        class="rounded border-slate-300 text-teal-700 focus:ring-teal-700"
                    >
                    <span>Unit Poliklinik Aktif Melayani Pendaftaran</span>
                </label>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2 px-4 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors cursor-pointer">
                        {{ $editPolyclinic ? 'Simpan Perubahan Poliklinik' : 'Simpan Poliklinik Baru' }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Tabel Daftar Poliklinik --}}
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h2 class="text-sm font-semibold text-slate-800">Daftar Unit Poliklinik Terdaftar</h2>
                <span class="text-xs text-slate-500 code-data">{{ $polyclinics->count() }} unit</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                            <th class="py-2.5 px-4">Kode / Prefix</th>
                            <th class="py-2.5 px-3">Nama Poliklinik & Lokasi</th>
                            <th class="py-2.5 px-3 text-right">Tarif Karcis</th>
                            <th class="py-2.5 px-3 text-center">Dokter</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($polyclinics as $poli)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-4">
                                    <div class="font-semibold code-data text-slate-900">{{ $poli->code }}</div>
                                    <div class="text-[11px] text-slate-500 code-data">Antrean: {{ $poli->queue_prefix }}-001</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-medium text-slate-900">{{ $poli->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $poli->room_location ?: '-' }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-medium code-data text-slate-800">
                                    Rp {{ number_format((float) $poli->registration_fee, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-center code-data">{{ $poli->doctors_count }}</td>
                                <td class="py-2.5 px-3">
                                    @if($poli->is_active)
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-emerald-50 text-emerald-800 border-emerald-200">Aktif</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-slate-100 text-slate-600 border-slate-300">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('master.polyclinics.index', ['edit' => $poli->id]) }}" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('master.polyclinics.destroy', $poli) }}" class="inline-block ml-1" onsubmit="return confirm('Hapus atau nonaktifkan poliklinik ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 font-medium cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
