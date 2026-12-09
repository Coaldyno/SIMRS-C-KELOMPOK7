@extends('layouts.app')

@section('title', 'Resume Medis ' . $registration->registration_number)
@section('page_title', 'Resume Medis Rawat Jalan & Bukti Tindak Lanjut')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Resume Medis
        </button>
        <a href="{{ route('emr.examine', $registration) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            Kembali ke EMR
        </a>
    </div>
@endsection

@section('content')
    @php $mr = $registration->medicalRecord; @endphp
    <div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-lg p-8 print-surface text-xs">
        <div class="border-b-2 border-slate-900 pb-4 mb-5 flex justify-between items-center">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto object-contain">
                <div>
                    <div class="text-sm font-bold uppercase text-slate-900">RSUD SEHAT SENTOSA</div>
                    <div class="text-xs font-medium text-slate-600">RINGKASAN PELAYANAN MEDIS RAWAT JALAN (RESUME MEDIS)</div>
                </div>
            </div>
            <div class="text-right code-data">
                <div class="font-bold">{{ $registration->patient->rm_number }}</div>
                <div class="text-slate-500">{{ $registration->registration_number }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-5 pb-4 border-b border-slate-200">
            <div>
                <div><span class="text-slate-500">Nama Pasien:</span> <strong>{{ $registration->patient->name }}</strong></div>
                <div><span class="text-slate-500">Tgl. Lahir / Usia:</span> <span class="code-data">{{ $registration->patient->birth_date->format('d/m/Y') }}</span> ({{ $registration->patient->ageLabel() }})</div>
                <div><span class="text-slate-500">Penjamin:</span> <strong class="uppercase">{{ $registration->payment_type }}</strong> {{ $registration->sep_number ? '· SEP '.$registration->sep_number : '' }}</div>
            </div>
            <div>
                <div><span class="text-slate-500">Poliklinik:</span> <strong>{{ $registration->polyclinic->name }}</strong></div>
                <div><span class="text-slate-500">Dokter Pemeriksa:</span> <strong>{{ $registration->doctor->name }}</strong></div>
                <div><span class="text-slate-500">Tanggal Periksa:</span> <span class="code-data">{{ $mr?->examined_at?->format('d/m/Y H:i') ?? $registration->registration_date->format('d/m/Y') }}</span></div>
            </div>
        </div>

        @if($mr)
            <div class="space-y-3 mb-5">
                <div class="p-2.5 rounded bg-slate-50 border border-slate-200 code-data">
                    <strong>TTV:</strong> TD {{ $mr->blood_pressure ?: '-' }} mmHg | Suhu {{ $mr->temperature ?: '-' }} °C | BB {{ $mr->weight ?: '-' }} kg | Nadi {{ $mr->pulse ?: '-' }} x/mnt
                </div>
                <div><strong>Subjective (S):</strong> {{ $mr->subjective }}</div>
                <div><strong>Objective (O):</strong> {{ $mr->objective }}</div>
                <div>
                    <strong>Assessment / Diagnosa Utama (A):</strong>
                    <span class="code-data font-bold">[{{ $mr->icd10_code }}]</span> {{ $mr->diagnosis_name }}
                </div>
                <div><strong>Plan / Terapi (P):</strong> {{ $mr->plan }}</div>
                <div>
                    <strong>Tindak Lanjut:</strong> {{ $mr->followUpLabel() }}
                    @if($mr->follow_up_type === 'kontrol_ulang')
                        — No. Surat Kontrol: <span class="code-data font-bold">{{ $mr->control_letter_number }}</span> (Tanggal Kontrol: <span class="code-data">{{ $mr->follow_up_date?->format('d/m/Y') }}</span>)
                    @elseif($mr->follow_up_type === 'rujuk_internal' && $mr->referredPolyclinic)
                        — Tujuan Rujukan: <strong>{{ $mr->referredPolyclinic->name }}</strong>
                    @endif
                </div>
            </div>
        @endif

        @if($registration->prescription && $registration->prescription->items->isNotEmpty())
            <div class="mb-6">
                <div class="font-bold mb-2">Rincian Terapi Obat (E-Resep {{ $registration->prescription->prescription_number }}):</div>
                <table class="w-full border border-slate-300 border-collapse">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-300">
                            <th class="py-1.5 px-3 text-left">Nama Obat</th>
                            <th class="py-1.5 px-3 text-center">Jumlah</th>
                            <th class="py-1.5 px-3 text-left">Aturan Pakai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($registration->prescription->items as $it)
                            <tr>
                                <td class="py-1.5 px-3">{{ $it->medicine->name }}</td>
                                <td class="py-1.5 px-3 text-center code-data">{{ $it->quantity }} {{ $it->medicine->unit }}</td>
                                <td class="py-1.5 px-3">{{ $it->dosage }} ({{ $it->instructions }})</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="flex justify-end pt-6 border-t border-slate-200">
            <div class="text-center w-64">
                <div class="text-slate-500 mb-14">Dokter Penanggung Jawab Pelayanan</div>
                <div class="font-bold text-slate-900 underline">{{ $registration->doctor->name }}</div>
                <div class="code-data text-[11px] text-slate-500">SIP: {{ $registration->doctor->sip_number }}</div>
            </div>
        </div>
    </div>
@endsection
