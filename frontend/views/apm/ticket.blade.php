@extends('layouts.kiosk')

@section('title', 'Struk Antrean ' . $registration->queue_code)

@section('content')
    <div class="max-w-md mx-auto bg-white border border-slate-300 rounded-xl p-6 shadow-xs print-surface">
        <div class="text-center border-b border-dashed border-slate-300 pb-4">
            <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto mx-auto mb-2 object-contain">
            <div class="text-xs font-bold uppercase tracking-wide text-slate-800">RSUD SEHAT SENTOSA</div>
            <div class="text-xs font-medium text-slate-600">Bukti Check-In Anjungan Mandiri (APM)</div>
            <div class="text-[11px] text-slate-400 code-data mt-0.5">{{ $registration->registration_number }} · {{ $registration->created_at->format('d/m/Y H:i') }} WIB</div>
        </div>

        <div class="py-5 text-center border-b border-dashed border-slate-300">
            <div class="text-xs font-medium text-slate-500">Nomor Antrean Poliklinik</div>
            <div class="text-5xl font-bold text-[#0B6B8A] code-data tracking-tight my-2">{{ $registration->queue_code }}</div>
            <div class="text-sm font-bold text-slate-900">{{ $registration->polyclinic->name }}</div>
            <div class="text-xs text-slate-500 mt-0.5">{{ $registration->polyclinic->room_location }}</div>
        </div>

        <dl class="py-4 space-y-2 text-xs border-b border-dashed border-slate-300">
            <div class="flex justify-between">
                <dt class="text-slate-500">Nama Pasien</dt>
                <dd class="font-bold text-slate-900">{{ $registration->patient->name }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Nomor Rekam Medis</dt>
                <dd class="font-semibold code-data text-slate-900">{{ $registration->patient->rm_number }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Dokter Pemeriksa</dt>
                <dd class="font-medium text-slate-800 text-right">{{ $registration->doctor->name }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Jenis Penjamin</dt>
                <dd class="font-semibold text-slate-900">{{ $registration->payment_type === 'bpjs' ? 'BPJS Kesehatan / JKN' : 'Umum / Mandiri' }}</dd>
            </div>
            @if($registration->sep_number)
                <div class="flex justify-between">
                    <dt class="text-slate-500">Nomor SEP Terbit</dt>
                    <dd class="font-semibold code-data text-[#0B6B8A]">{{ $registration->sep_number }}</dd>
                </div>
            @endif
            <div class="flex justify-between">
                <dt class="text-slate-500">Status Kunjungan</dt>
                <dd class="font-semibold capitalize text-amber-700">{{ $registration->status }}</dd>
            </div>
        </dl>

        <div class="pt-3 text-center text-[11px] text-slate-500 leading-relaxed">
            Silakan menuju ruang tunggu <strong>{{ $registration->polyclinic->name }}</strong>. Petugas Perawat akan memanggil nomor antrean Anda untuk skrining tanda vital.
        </div>

        <div class="no-print mt-6 pt-4 border-t border-slate-100 flex items-center gap-3">
            <button onclick="window.print()" class="flex-1 py-2.5 px-4 rounded-lg bg-[#0B6B8A] hover:bg-[#095670] text-white text-xs font-semibold cursor-pointer">
                Cetak Struk Antrean
            </button>
            <a href="{{ route('apm.index') }}" class="py-2.5 px-4 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                Selesai
            </a>
        </div>
    </div>
@endsection
