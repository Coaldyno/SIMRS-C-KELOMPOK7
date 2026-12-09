@extends('layouts.app')

@section('title', 'Bukti Penyerahan Obat ' . $prescription->prescription_number)
@section('page_title', 'Lembar Bukti Serah Terima Obat & Informasi Obat (PIO)')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Bukti Serah Obat
        </button>
        <a href="{{ route('pharmacy.show', $prescription) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            Kembali
        </a>
    </div>
@endsection

@section('content')
    @php
        $reg = $prescription->registration;
        $patient = $reg->patient;
        $mr = $prescription->medicalRecord;
    @endphp
    <div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-lg p-8 print-surface text-xs">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-4 mb-5">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto object-contain">
                <div>
                    <div class="text-sm font-bold uppercase tracking-wide text-slate-900">INSTALASI FARMASI — RSUD SEHAT SENTOSA</div>
                    <div class="text-xs text-slate-600">BUKTI TELAAH FARMASETIK & SERAH TERIMA OBAT RAWAT JALAN</div>
                </div>
            </div>
            <div class="text-right code-data">
                <div class="font-bold text-sm text-slate-900">{{ $prescription->prescription_number }}</div>
                <div class="text-slate-500">{{ ($prescription->dispensed_at ?? $prescription->created_at)->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-5 pb-4 border-b border-slate-200">
            <div class="space-y-1">
                <div><span class="text-slate-500">Nama Pasien:</span> <strong>{{ $patient->name }}</strong> ({{ $patient->gender }})</div>
                <div><span class="text-slate-500">No. RM / Usia:</span> <span class="code-data font-semibold">{{ $patient->rm_number }}</span> · {{ $patient->ageLabel() }}</div>
                <div><span class="text-slate-500">Riwayat Alergi:</span> <strong>{{ $patient->allergies ?: 'Tidak ada alergi tercatat' }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-500">Poliklinik Asal:</span> <strong>{{ $reg->polyclinic->name }}</strong></div>
                <div><span class="text-slate-500">Dokter Penulis:</span> <strong>{{ $reg->doctor->name }}</strong></div>
                <div><span class="text-slate-500">Diagnosa ICD-10:</span> <span class="code-data font-semibold">{{ $mr?->icd10_code ?: '-' }}</span></div>
            </div>
        </div>

        <table class="w-full border-collapse mb-5">
            <thead>
                <tr class="border-y border-slate-300 bg-slate-50 text-[11px] uppercase">
                    <th class="py-2 px-2 text-left">Kode & Nama Sediaan Obat</th>
                    <th class="py-2 px-2 text-center">Jumlah</th>
                    <th class="py-2 px-2 text-left">Aturan Pakai (Signa)</th>
                    <th class="py-2 px-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($prescription->items as $item)
                    <tr>
                        <td class="py-2 px-2">
                            <div class="font-semibold text-slate-900">{{ $item->medicine->name }}</div>
                            <div class="text-[11px] code-data text-slate-500">{{ $item->medicine->code }}</div>
                        </td>
                        <td class="py-2 px-2 text-center code-data font-semibold">{{ $item->quantity }} {{ $item->medicine->unit }}</td>
                        <td class="py-2 px-2">{{ $item->dosage }} ({{ $item->instructions ?: 'Sesudah makan' }})</td>
                        <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-900 font-bold">
                    <td colspan="3" class="py-2.5 px-2 text-right">TOTAL NILAI SEDIAAN OBAT</td>
                    <td class="py-2.5 px-2 text-right code-data">Rp {{ number_format($prescription->totalAmount(), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="p-3 rounded bg-slate-50 border border-slate-200 mb-6 space-y-1">
            <div class="font-semibold text-slate-800">Checklist Verifikasi Telaah Farmasi:</div>
            <div class="grid grid-cols-3 gap-2 text-[11px]">
                <div>[{{ $prescription->review_patient ? 'v' : ' ' }}] Tepat Identitas Pasien</div>
                <div>[{{ $prescription->review_drug ? 'v' : ' ' }}] Tepat Obat & Alergi</div>
                <div>[{{ $prescription->review_dose ? 'v' : ' ' }}] Tepat Dosis & Etiket</div>
            </div>
            @if($prescription->pharmacy_notes)
                <div class="pt-1 text-slate-600">Catatan Edukasi / PIO: {{ $prescription->pharmacy_notes }}</div>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-8 pt-4 border-t border-slate-200 text-center">
            <div>
                <div class="text-slate-500 mb-12">Penerima Obat (Pasien / Keluarga)</div>
                <div class="font-semibold text-slate-900">({{ $patient->name }})</div>
            </div>
            <div>
                <div class="text-slate-500 mb-12">Apoteker Penanggung Jawab</div>
                <div class="font-semibold text-slate-900">({{ $prescription->pharmacist?->name ?? auth()->user()->name }})</div>
            </div>
        </div>
    </div>
@endsection
