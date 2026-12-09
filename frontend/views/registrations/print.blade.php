@extends('layouts.app')

@section('title', 'Bukti Registrasi ' . $registration->registration_number)
@section('page_title', 'Lembar Bukti Registrasi & Surat Eligibilitas Peserta (SEP)')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Dokumen
        </button>
        <a href="{{ route('registrations.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            Kembali
        </a>
    </div>
@endsection

@section('content')
    <div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-lg p-8 print-surface">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-4 mb-5">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto object-contain">
                <div>
                    <div class="text-sm font-bold uppercase tracking-wide text-slate-900">RSUD SEHAT SENTOSA — INSTALASI RAWAT JALAN</div>
                    <div class="text-xs text-slate-600">
                        {{ $registration->payment_type === 'bpjs' ? 'SURAT ELIGIBILITAS PESERTA (SEP) & BUKTI ANTREAN POLI' : 'BUKTI REGISTRASI KUNJUNGAN PASIEN UMUM' }}
                    </div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[11px] text-slate-500">Nomor Antrean Poli</div>
                <div class="text-3xl font-bold code-data text-[#0B6B8A]">{{ $registration->queue_code }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 text-xs mb-6">
            <div class="space-y-2">
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">No. Registrasi</span>
                    <span class="font-semibold code-data">{{ $registration->registration_number }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Tanggal Kunjungan</span>
                    <span class="font-semibold code-data">{{ $registration->registration_date->format('d/m/Y') }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Nomor Rekam Medis</span>
                    <span class="font-bold code-data">{{ $registration->patient->rm_number }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Nama Pasien</span>
                    <span class="font-bold">{{ $registration->patient->name }} ({{ $registration->patient->gender }})</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Tanggal Lahir</span>
                    <span class="code-data">{{ $registration->patient->birth_date->format('d/m/Y') }} ({{ $registration->patient->ageLabel() }})</span>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Poliklinik Tujuan</span>
                    <span class="font-bold">{{ $registration->polyclinic->name }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Dokter Pemeriksa</span>
                    <span class="font-semibold">{{ $registration->doctor->name }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-1">
                    <span class="text-slate-500">Jenis Penjamin</span>
                    <span class="font-bold uppercase">{{ $registration->payment_type }}</span>
                </div>
                @if($registration->payment_type === 'bpjs')
                    <div class="flex justify-between border-b border-slate-100 pb-1">
                        <span class="text-slate-500">Nomor SEP</span>
                        <span class="font-bold code-data">{{ $registration->sep_number }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-1">
                        <span class="text-slate-500">Nomor Rujukan</span>
                        <span class="code-data">{{ $registration->referral_number }}</span>
                    </div>
                @else
                    <div class="flex justify-between border-b border-slate-100 pb-1">
                        <span class="text-slate-500">Tarif Karcis Poli</span>
                        <span class="font-semibold code-data">Rp {{ number_format((float) $registration->polyclinic->registration_fee, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-8 pt-6 border-t border-slate-200 text-xs text-center">
            <div>
                <div class="text-slate-500 mb-12">Pasien / Keluarga</div>
                <div class="font-semibold text-slate-800">({{ $registration->patient->name }})</div>
            </div>
            <div>
                <div class="text-slate-500 mb-12">Petugas Pendaftaran IRJ</div>
                <div class="font-semibold text-slate-800">({{ $registration->registrar?->name ?? 'Anjungan Mandiri APM' }})</div>
            </div>
        </div>
    </div>
@endsection
