@extends('layouts.app')

@section('title', 'Kuitansi ' . $billing->invoice_number)
@section('page_title', 'Dokumen Kuitansi Kasir / Bukti Verifikasi Klaim Rawat Jalan')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Kuitansi Resmi
        </button>
        <a href="{{ route('billing.show', $registration) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            Kembali
        </a>
    </div>
@endsection

@section('content')
    <div class="max-w-3xl mx-auto bg-white border border-slate-300 rounded-lg p-8 print-surface text-xs">
        <div class="flex justify-between items-center border-b-2 border-slate-900 pb-4 mb-5">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Sehat Sentosa" class="h-11 w-auto object-contain">
                <div>
                    <div class="text-sm font-bold uppercase tracking-wide text-slate-900">RSUD SEHAT SENTOSA</div>
                    <div class="text-xs font-medium text-slate-600">
                        {{ $registration->payment_type === 'bpjs' ? 'LEMBAR VERIFIKASI BIAYA PELAYANAN KLAIM JKN RAWAT JALAN' : 'KUITANSI RESMI PEMBAYARAN RAWAT JALAN' }}
                    </div>
                </div>
            </div>
            <div class="text-right code-data">
                <div class="font-bold text-sm text-slate-900">{{ $billing->invoice_number }}</div>
                <div class="text-slate-500">Tanggal: {{ ($billing->paid_at ?? now())->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-5 pb-4 border-b border-slate-200">
            <div class="space-y-1">
                <div><span class="text-slate-500">Nama Pasien:</span> <strong>{{ $registration->patient->name }}</strong></div>
                <div><span class="text-slate-500">Nomor RM:</span> <span class="code-data font-bold">{{ $registration->patient->rm_number }}</span></div>
                <div><span class="text-slate-500">No. Registrasi:</span> <span class="code-data">{{ $registration->registration_number }}</span></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-500">Poliklinik / Dokter:</span> <strong>{{ $registration->polyclinic->name }} — {{ $registration->doctor->name }}</strong></div>
                <div><span class="text-slate-500">Diagnosa ICD-10:</span> <span class="code-data font-bold">{{ $registration->medicalRecord?->icd10_code ?: '-' }}</span></div>
                <div>
                    <span class="text-slate-500">Penjamin:</span>
                    <strong class="uppercase">{{ $registration->payment_type }}</strong>
                    @if($registration->sep_number)
                        · SEP <span class="code-data font-semibold">{{ $registration->sep_number }}</span>
                    @endif
                </div>
            </div>
        </div>

        <table class="w-full border-collapse mb-5">
            <thead>
                <tr class="border-y border-slate-300 bg-slate-50 text-[11px] uppercase">
                    <th class="py-2 px-2 text-left">Uraian Komponen Biaya</th>
                    <th class="py-2 px-2 text-center">Qty</th>
                    <th class="py-2 px-2 text-right">Harga Satuan</th>
                    <th class="py-2 px-2 text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <tr>
                    <td class="py-2 px-2">Karcis Pendaftaran {{ $registration->polyclinic->name }}</td>
                    <td class="py-2 px-2 text-center code-data">1</td>
                    <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $billing->registration_fee, 0, ',', '.') }}</td>
                    <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $billing->registration_fee, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="py-2 px-2">Jasa Konsultasi Dokter ({{ $registration->doctor->name }})</td>
                    <td class="py-2 px-2 text-center code-data">1</td>
                    <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $billing->consultation_fee, 0, ',', '.') }}</td>
                    <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $billing->consultation_fee, 0, ',', '.') }}</td>
                </tr>
                @foreach($registration->prescriptions as $rx)
                    @foreach($rx->items as $item)
                        <tr>
                            <td class="py-2 px-2">Obat ({{ $rx->prescription_number }}): {{ $item->medicine->name }}</td>
                            <td class="py-2 px-2 text-center code-data">{{ $item->quantity }}</td>
                            <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="py-2 px-2 text-right code-data">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-900 font-bold text-sm">
                    <td colspan="3" class="py-2.5 px-2 text-right">TOTAL BIAYA PELAYANAN</td>
                    <td class="py-2.5 px-2 text-right code-data">Rp {{ number_format((float) $billing->grand_total, 0, ',', '.') }}</td>
                </tr>
                @if($registration->payment_type === 'umum' && $billing->status === 'lunas')
                    <tr>
                        <td colspan="3" class="py-1 px-2 text-right text-slate-600">Diterima ({{ strtoupper($billing->payment_method) }})</td>
                        <td class="py-1 px-2 text-right code-data">Rp {{ number_format((float) $billing->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="py-1 px-2 text-right text-slate-600">Kembalian</td>
                        <td class="py-1 px-2 text-right code-data">Rp {{ number_format((float) $billing->change_amount, 0, ',', '.') }}</td>
                    </tr>
                @else
                    <tr>
                        <td colspan="3" class="py-1.5 px-2 text-right font-semibold">Status Penjaminan BPJS/JKN</td>
                        <td class="py-1.5 px-2 text-right font-bold uppercase">{{ str_replace('_', ' ', $billing->status) }}</td>
                    </tr>
                @endif
            </tfoot>
        </table>

        <div class="grid grid-cols-2 gap-8 pt-6 border-t border-slate-200 text-center">
            <div>
                <div class="text-slate-500 mb-12">Pasien / Keluarga</div>
                <div class="font-semibold">({{ $registration->patient->name }})</div>
            </div>
            <div>
                <div class="text-slate-500 mb-12">Petugas Kasir / Verifikator Klaim</div>
                <div class="font-semibold">({{ $billing->cashier?->name ?? auth()->user()->name }})</div>
            </div>
        </div>
    </div>
@endsection
