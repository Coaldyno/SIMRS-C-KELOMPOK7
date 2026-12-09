@extends('layouts.app')

@section('title', 'Berkas Pasien ' . $patient->rm_number)
@section('page_title', 'Berkas Induk & Riwayat Kunjungan Pasien')
@section('page_subtitle', 'Nomor Rekam Medis: ' . $patient->rm_number . ' — ' . $patient->name)

@section('header_actions')
    <div class="flex gap-2">
        <a href="{{ route('registrations.create', ['patient_id' => $patient->id]) }}" class="px-3.5 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
            + Daftarkan Kunjungan Poli
        </a>
        <a href="{{ route('patients.index') }}" class="px-3 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
            Daftar Pasien
        </a>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Panel Biodata Pasien --}}
        <div class="lg:col-span-5 bg-white border border-slate-200 rounded p-5">
            <h2 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3 mb-4">Pembaruan Biodata Sosial Pasien</h2>
            <form method="POST" action="{{ route('patients.update', $patient) }}" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor RM</label>
                        <input type="text" value="{{ $patient->rm_number }}" disabled class="w-full px-3 py-2 text-xs code-data font-bold bg-slate-100 border border-slate-300 rounded text-slate-700">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIK KTP</label>
                        <input type="text" name="nik" value="{{ old('nik', $patient->nik) }}" maxlength="16" required class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor KK</label>
                        <input type="text" name="kk_number" value="{{ old('kk_number', $patient->kk_number) }}" maxlength="16" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kartu BPJS</label>
                        <input type="text" name="bpjs_number" value="{{ old('bpjs_number', $patient->bpjs_number) }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $patient->name) }}" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded">
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">L/P</label>
                        <select name="gender" class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white">
                            <option value="L" @selected($patient->gender === 'L')>Laki-laki</option>
                            <option value="P" @selected($patient->gender === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tgl. Lahir</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date', $patient->birth_date->format('Y-m-d')) }}" required class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gol. Darah</label>
                        <select name="blood_type" class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white">
                            <option value="">-</option>
                            @foreach(['A', 'B', 'AB', 'O'] as $bt)
                                <option value="{{ $bt }}" @selected($patient->blood_type === $bt)>{{ $bt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                        <input type="text" name="birth_place" value="{{ old('birth_place', $patient->birth_place) }}" class="w-full px-3 py-2 text-xs border border-slate-300 rounded">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone', $patient->phone) }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea name="address" rows="2" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded">{{ old('address', $patient->address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-rose-800 mb-1">Riwayat Alergi Obat</label>
                    <input type="text" name="allergies" value="{{ old('allergies', $patient->allergies) }}" class="w-full px-3 py-2 text-xs border border-rose-200 bg-rose-50/30 rounded">
                </div>

                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Perbarui Biodata Pasien
                </button>
            </form>
        </div>

        {{-- Riwayat Kunjungan & Rekam Medis --}}
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h2 class="text-sm font-semibold text-slate-800">Riwayat Kunjungan Rawat Jalan Permanen</h2>
                <span class="text-xs text-slate-500 code-data">{{ $patient->registrations->count() }} kunjungan</span>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse($patient->registrations as $reg)
                    <div class="p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <div class="font-semibold text-slate-900">
                                <span class="code-data">{{ $reg->registration_date->format('d/m/Y') }}</span> · {{ $reg->polyclinic->name }} ({{ $reg->queue_code }})
                            </div>
                            <span class="px-2 py-0.5 rounded border text-[11px] font-medium bg-slate-50 border-slate-200 text-slate-700">
                                {{ $reg->careStageLabel() }}
                            </span>
                        </div>
                        <div class="text-slate-600">
                            Dokter: <strong>{{ $reg->doctor->name }}</strong> · Penjamin: <strong class="uppercase">{{ $reg->payment_type }}</strong>
                            @if($reg->sep_number)
                                · SEP: <span class="code-data">{{ $reg->sep_number }}</span>
                            @endif
                        </div>
                        @if($reg->medicalRecord && $reg->medicalRecord->icd10_code)
                            <div class="mt-2 p-2.5 rounded bg-slate-50 border border-slate-200 space-y-1">
                                <div>
                                    <span class="font-semibold code-data text-teal-800">[{{ $reg->medicalRecord->icd10_code }}]</span>
                                    <span class="font-medium text-slate-900">{{ $reg->medicalRecord->diagnosis_name }}</span>
                                </div>
                                <div class="text-slate-600">
                                    TTV: TD <span class="code-data">{{ $reg->medicalRecord->blood_pressure ?: '-' }}</span> mmHg,
                                    Suhu <span class="code-data">{{ $reg->medicalRecord->temperature ?: '-' }}</span> °C,
                                    BB <span class="code-data">{{ $reg->medicalRecord->weight ?: '-' }}</span> kg
                                </div>
                                <div class="text-slate-700">Plan: {{ $reg->medicalRecord->plan }}</div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-slate-500">Belum ada riwayat kunjungan tercatat untuk pasien ini.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
