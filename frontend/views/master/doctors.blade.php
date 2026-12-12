@extends('layouts.app')

@section('title', 'Master Dokter')
@section('page_title', 'Master Data Dokter Pemeriksa')
@section('page_subtitle', 'Pengelolaan tenaga medis poliklinik, Nomor SIP, jadwal praktik, dan tarif jasa konsultasi')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    {{ $editDoctor ? 'Ubah Data Dokter' : 'Tambah Dokter Pemeriksa' }}
                </h2>
                @if($editDoctor)
                    <a href="{{ route('master.doctors.index') }}" class="text-xs text-slate-500 hover:text-slate-800">Batal Ubah</a>
                @endif
            </div>

            <form
                method="POST"
                action="{{ $editDoctor ? route('master.doctors.update', $editDoctor) : route('master.doctors.store') }}"
                class="space-y-3.5"
            >
                @csrf
                @if($editDoctor)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Poliklinik Penugasan</label>
                    <select name="polyclinic_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700">
                        <option value="">-- Pilih Poliklinik --</option>
                        @foreach($polyclinics as $poli)
                            <option value="{{ $poli->id }}" @selected((int) old('polyclinic_id', $editDoctor?->polyclinic_id) === $poli->id)>
                                {{ $poli->name }} ({{ $poli->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SIP Dokter</label>
                    <input
                        type="text"
                        name="sip_number"
                        value="{{ old('sip_number', $editDoctor?->sip_number) }}"
                        required
                        placeholder="503/SIP.DOK/007/2026"
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $editDoctor?->name) }}"
                        required
                        placeholder="dr. Andi Pratama, Sp.M"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Spesialisasi / Kompetensi</label>
                    <input
                        type="text"
                        name="specialization"
                        value="{{ old('specialization', $editDoctor?->specialization) }}"
                        required
                        placeholder="Spesialis Mata"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jasa Konsultasi Pemeriksaan (Rp)</label>
                    <input
                        type="number"
                        name="consultation_fee"
                        value="{{ old('consultation_fee', $editDoctor ? (int) $editDoctor->consultation_fee : 100000) }}"
                        min="0"
                        step="1000"
                        required
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jadwal Praktik Reguler</label>
                    <input
                        type="text"
                        name="schedule_notes"
                        value="{{ old('schedule_notes', $editDoctor?->schedule_notes) }}"
                        placeholder="Senin - Jumat, 08:00 - 14:00"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tautkan Akun Login Dokter (Opsional)</label>
                    <select name="user_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700">
                        <option value="">-- Tidak Ditautkan Khusus --</option>
                        @foreach($doctorUsers as $u)
                            <option value="{{ $u->id }}" @selected((int) old('user_id', $editDoctor?->user_id) === $u->id)>
                                {{ $u->name }} ({{ $u->username }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-700 pt-1">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $editDoctor ? $editDoctor->is_active : true))
                        class="rounded border-slate-300 text-teal-700 focus:ring-teal-700"
                    >
                    <span>Status Praktik · Aktif melayani di poliklinik</span>
                </label>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2 px-4 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors cursor-pointer">
                        {{ $editDoctor ? 'Simpan Perubahan Dokter' : 'Simpan Data Dokter' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white border border-slate-200 rounded overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h2 class="text-sm font-semibold text-slate-800">Daftar Dokter Poliklinik</h2>
                <span class="text-xs text-slate-500 code-data">{{ $doctors->count() }} dokter</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                            <th class="py-2.5 px-4">Nama Dokter & SIP</th>
                            <th class="py-2.5 px-3">Poliklinik & Jadwal</th>
                            <th class="py-2.5 px-3 text-right">Jasa Konsultasi</th>
                            <th class="py-2.5 px-3">Status Praktik</th>
                            <th class="py-2.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($doctors as $doc)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-4">
                                    <div class="font-semibold text-slate-900">{{ $doc->name }}</div>
                                    <div class="text-[11px] text-slate-500 code-data">SIP: {{ $doc->sip_number }}</div>
                                    <div class="text-[11px] text-teal-700">{{ $doc->specialization }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-medium text-slate-800">{{ $doc->polyclinic->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $doc->schedule_notes ?: '-' }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-medium code-data text-slate-900">
                                    Rp {{ number_format((float) $doc->consultation_fee, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($doc->is_active)
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-emerald-50 text-emerald-800 border-emerald-200">Aktif</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-slate-100 text-slate-600 border-slate-300">Cuti / Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('master.doctors.index', ['edit' => $doc->id]) }}" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('master.doctors.destroy', $doc) }}" class="inline-block ml-1" onsubmit="return confirm('Hapus atau nonaktifkan dokter ini?')">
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
