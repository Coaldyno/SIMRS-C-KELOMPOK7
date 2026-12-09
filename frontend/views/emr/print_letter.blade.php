@extends('layouts.app')

@section('title', 'Surat Tindak Lanjut ' . $registration->registration_number)
@section('page_title', 'Dokumen Surat Kontrol (SKDP) / Rujukan Internal Poliklinik')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Surat Resmi
        </button>
        <a href="{{ route('emr.examine', $registration) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            Kembali ke EMR
        </a>
    </div>
@endsection

@section('content')
    @php
        $mr = $registration->medicalRecord;
        $isControl = $mr?->follow_up_type === 'kontrol_ulang';
        $isReferral = $mr?->follow_up_type === 'rujuk_internal';
    @endphp
    <div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-lg p-8 print-surface text-xs">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-4 mb-6">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto object-contain">
                <div>
                    <div class="text-sm font-bold uppercase text-slate-900">RSUD SEHAT SENTOSA — INSTALASI RAWAT JALAN</div>
                    <div class="text-xs font-semibold text-slate-600">
                        @if($isControl)
                            SURAT KETERANGAN DALAM PERAWATAN / SURAT KONTROL ULANG (SKDP)
                        @elseif($isReferral)
                            SURAT PENGANTAR RUJUKAN INTERNAL ANTAR POLIKLINIK
                        @else
                            SURAT KETERANGAN SELESAI PELAYANAN RAWAT JALAN
                        @endif
                    </div>
                </div>
            </div>
            <div class="text-right code-data">
                <div class="font-bold text-slate-900">{{ $mr?->control_letter_number ?? $registration->registration_number }}</div>
                <div class="text-slate-500">Tgl Terbit: {{ now()->format('d/m/Y') }}</div>
            </div>
        </div>

        <p class="mb-4 text-slate-700 leading-relaxed">
            Yang bertanda tangan di bawah ini, Dokter Pemeriksa pada <strong>{{ $registration->polyclinic->name }} RSUD Sehat Sentosa</strong>, menerangkan bahwa pasien berikut:
        </p>

        <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2 mb-5">
            <div class="grid grid-cols-3"><span class="text-slate-500">Nama Lengkap Pasien</span><span class="col-span-2 font-bold text-slate-900">: {{ $registration->patient->name }} ({{ $registration->patient->gender }})</span></div>
            <div class="grid grid-cols-3"><span class="text-slate-500">Nomor Rekam Medis</span><span class="col-span-2 font-semibold code-data">: {{ $registration->patient->rm_number }}</span></div>
            <div class="grid grid-cols-3"><span class="text-slate-500">Tanggal Lahir / Usia</span><span class="col-span-2 code-data">: {{ $registration->patient->birth_date->format('d/m/Y') }} ({{ $registration->patient->ageLabel() }})</span></div>
            <div class="grid grid-cols-3"><span class="text-slate-500">Penjamin / Nomor SEP</span><span class="col-span-2 font-semibold">: {{ strtoupper($registration->payment_type) }} {{ $registration->sep_number ? '('.$registration->sep_number.')' : '' }}</span></div>
            <div class="grid grid-cols-3"><span class="text-slate-500">Diagnosa Kerja (ICD-10)</span><span class="col-span-2 font-semibold text-[#0B6B8A]">: [{{ $mr?->icd10_code ?: '-' }}] {{ $mr?->diagnosis_name ?: '-' }}</span></div>
        </div>

        <div class="space-y-2.5 mb-8 text-slate-800 leading-relaxed">
            <div><strong>Ringkasan Terapi & Instruksi Medis:</strong> {{ $mr?->plan ?: '-' }}</div>
            @if($isControl)
                <div class="p-3 rounded border border-[#CBE4EE] bg-[#EBF5FA]/50">
                    Pasien masih memerlukan evaluasi klinis lanjutan dan dijadwalkan untuk <strong>Kontrol Ulang</strong> ke
                    <strong>{{ $registration->polyclinic->name }}</strong> pada tanggal:
                    <strong class="code-data">{{ $mr->follow_up_date?->format('d/m/Y') }}</strong>.
                </div>
            @elseif($isReferral && $mr?->referredPolyclinic)
                <div class="p-3 rounded border border-[#CBE4EE] bg-[#EBF5FA]/50">
                    Mohon pemeriksaan dan tata laksana spesialistik lebih lanjut di <strong>{{ $mr->referredPolyclinic->name }}</strong> sesuai indikasi medis di atas.
                </div>
            @endif
        </div>

        <div class="flex justify-end pt-4 border-t border-slate-200">
            <div class="text-center w-64">
                <div class="text-slate-500 mb-14">Dokter Pemeriksa Poliklinik</div>
                <div class="font-bold text-slate-900 underline">{{ $registration->doctor->name }}</div>
                <div class="code-data text-[11px] text-slate-500">SIP: {{ $registration->doctor->sip_number }}</div>
            </div>
        </div>
    </div>
@endsection
