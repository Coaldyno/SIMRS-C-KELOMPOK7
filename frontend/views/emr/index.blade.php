@extends('layouts.app')

@section('title', 'Antrean Poliklinik & EMR')
@section('page_title', 'Antrean Pemeriksaan Poliklinik (EMR Rawat Jalan)')
@section('page_subtitle', 'Pemanggilan pasien, asesmen awal Tanda-Tanda Vital (Perawat), dan catatan medis SOAP & ICD-10 (Dokter)')

@section('content')
    <div class="bg-white border border-slate-200 rounded p-4 mb-5">
        <form method="GET" action="{{ route('emr.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-600 mb-1">Tanggal Pelayanan</label>
                <input type="date" name="date" value="{{ $date }}" class="w-full px-3 py-1.5 text-xs code-data border border-slate-300 rounded">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-600 mb-1">Filter Poliklinik</label>
                <select name="polyclinic_id" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded bg-white">
                    <option value="">Seluruh Poliklinik</option>
                    @foreach($polyclinics as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $polyclinicId === (string) $poli->id)>{{ $poli->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-600 mb-1">Status Kunjungan</label>
                <select name="status" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded bg-white">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected($status === 'menunggu')>Menunggu Panggilan</option>
                    <option value="diperiksa" @selected($status === 'diperiksa')>Sedang Diperiksa</option>
                    <option value="selesai" @selected($status === 'selesai')>Selesai Periksa</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-1.5 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Filter Antrean
                </button>
                <a href="{{ route('emr.index') }}" class="py-1.5 px-3 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                        <th class="py-2.5 px-4">Antrean</th>
                        <th class="py-2.5 px-3">Pasien & Keluhan Awal</th>
                        <th class="py-2.5 px-3">Poliklinik & Dokter</th>
                        <th class="py-2.5 px-3">Skrining TTV</th>
                        <th class="py-2.5 px-3">Diagnosa ICD-10</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-4 text-right">Tindakan Klinis</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($registrations as $reg)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-4 whitespace-nowrap">
                                <div class="text-sm font-bold code-data text-slate-900">{{ $reg->queue_code }}</div>
                                <div class="text-[10px] uppercase text-slate-500">{{ $reg->payment_type }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-slate-900">
                                    {{ $reg->patient->name }}
                                    <span class="text-slate-500 font-normal">({{ $reg->patient->gender }}, {{ $reg->patient->ageLabel() }})</span>
                                </div>
                                <div class="text-[11px] code-data text-slate-500">{{ $reg->patient->rm_number }}</div>
                                @if($reg->complaint_initial)
                                    <div class="text-[11px] text-slate-600 mt-0.5">Keluhan: {{ $reg->complaint_initial }}</div>
                                @endif
                                @if($reg->patient->allergies)
                                    <span class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[10px] font-semibold text-rose-800">
                                        Alergi: {{ $reg->patient->allergies }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-medium text-slate-900">{{ $reg->polyclinic->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $reg->doctor->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 code-data">
                                @if($reg->medicalRecord && $reg->medicalRecord->blood_pressure)
                                    <div class="text-slate-800">TD: {{ $reg->medicalRecord->blood_pressure }} mmHg</div>
                                    <div class="text-[11px] text-slate-500">S: {{ $reg->medicalRecord->temperature }}°C · BB: {{ $reg->medicalRecord->weight }} kg</div>
                                @else
                                    <span class="text-slate-400">Belum diinput</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                @if($reg->medicalRecord && $reg->medicalRecord->icd10_code)
                                    <span class="font-bold code-data text-teal-800">{{ $reg->medicalRecord->icd10_code }}</span>
                                    <div class="text-[11px] text-slate-600 truncate max-w-[180px]">{{ $reg->medicalRecord->diagnosis_name }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                @php
                                    $badge = match($reg->status) {
                                        'menunggu' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'diperiksa' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        'selesai' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-600 border-slate-300',
                                    };
                                @endphp
                                <span class="inline-block px-2 py-0.5 text-[11px] font-semibold uppercase rounded border {{ $badge }}">
                                    {{ $reg->status }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                @if($reg->status === 'menunggu')
                                    <form method="POST" action="{{ route('emr.call', $reg) }}" class="inline-block">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                                            Panggil / Periksa
                                        </button>
                                    </form>
                                @elseif($reg->status === 'diperiksa')
                                    <a href="{{ route('emr.examine', $reg) }}" class="inline-block px-3 py-1.5 rounded bg-sky-700 hover:bg-sky-800 text-white font-semibold">
                                        Lanjutkan EMR
                                    </a>
                                @else
                                    <a href="{{ route('emr.examine', $reg) }}" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                        Detail EMR
                                    </a>
                                    <a href="{{ route('emr.resume', $reg) }}" target="_blank" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                        Resume
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-500">Tidak ada antrean pasien poliklinik untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
