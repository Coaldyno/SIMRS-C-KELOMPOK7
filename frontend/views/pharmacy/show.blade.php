@extends('layouts.app')

@section('title', 'Telaah Resep ' . $prescription->prescription_number)
@section('page_title', 'Telaah E-Resep & Penyerahan Obat Pasien')
@section('page_subtitle', 'Nomor Resep: ' . $prescription->prescription_number . ' — ' . $prescription->registration->polyclinic->name)

@section('header_actions')
    <div class="flex gap-2">
        <a href="{{ route('pharmacy.receipt', $prescription) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold">
            Bukti Serah Obat
        </a>
        <a href="{{ route('pharmacy.label', $prescription) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold">
            Cetak Etiket Obat
        </a>
        <a href="{{ route('pharmacy.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-medium">
            &larr; Antrean E-Resep
        </a>
    </div>
@endsection

@section('content')
    @php
        $reg = $prescription->registration;
        $patient = $reg->patient;
        $mr = $prescription->medicalRecord;
        $isDispensed = $prescription->status === 'diserahkan';
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Ringkasan Klinis Pasien untuk Telaah Dosis & Alergi --}}
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5 space-y-4">
            <div class="border-b border-slate-200 pb-3">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-teal-700">Data Klinis Penunjang Telaah</div>
                <div class="text-base font-bold text-slate-900 mt-0.5">{{ $patient->name }}</div>
                <div class="text-xs code-data text-slate-600">{{ $patient->rm_number }} · {{ $patient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $patient->ageLabel() }}</div>
            </div>

            @if($patient->allergies)
                <div class="p-3 rounded border-2 border-rose-400 bg-rose-50 text-rose-900 text-xs">
                    <div class="font-bold uppercase tracking-wider text-[10px]">Peringatan Alergi Pasien</div>
                    <div class="font-bold mt-0.5">{{ $patient->allergies }}</div>
                </div>
            @else
                <div class="p-2.5 rounded border border-emerald-200 bg-emerald-50/60 text-emerald-900 text-xs">
                    Tidak ada catatan alergi obat pada rekam medis pasien.
                </div>
            @endif

            <dl class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Berat Badan / Suhu</dt>
                    <dd class="code-data font-semibold">{{ $mr?->weight ?: '-' }} kg / {{ $mr?->temperature ?: '-' }} °C</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Tekanan Darah</dt>
                    <dd class="code-data font-semibold">{{ $mr?->blood_pressure ?: '-' }} mmHg</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Dokter Penulis Resep</dt>
                    <dd class="font-semibold text-right">{{ $reg->doctor->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Penjamin Biaya</dt>
                    <dd class="font-bold uppercase">{{ $reg->payment_type }}</dd>
                </div>
                <div class="pt-2 border-t border-slate-100">
                    <dt class="text-slate-500 mb-0.5">Diagnosa Utama (ICD-10)</dt>
                    <dd class="font-semibold text-slate-900">
                        <span class="code-data text-teal-800">[{{ $mr?->icd10_code }}]</span> {{ $mr?->diagnosis_name }}
                    </dd>
                </div>
                @if($mr?->plan)
                    <div class="pt-1">
                        <dt class="text-slate-500 mb-0.5">Instruksi Plan Dokter</dt>
                        <dd class="text-slate-700">{{ $mr->plan }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Tabel Daftar Obat & Checklist Konfirmasi Penyerahan --}}
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white border border-slate-200 rounded overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-sm font-semibold text-slate-900">Daftar Sediaan Obat pada E-Resep</h2>
                    <span class="px-2.5 py-0.5 rounded border text-[11px] font-semibold uppercase {{ $isDispensed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        {{ $prescription->status }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                                <th class="py-2.5 px-4">Kode & Nama Obat</th>
                                <th class="py-2.5 px-3">Aturan Pakai / Signa</th>
                                <th class="py-2.5 px-3 text-center">Qty</th>
                                <th class="py-2.5 px-3 text-center">Stok Depo</th>
                                <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                                <th class="py-2.5 px-4 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($prescription->items as $item)
                                <tr>
                                    <td class="py-2.5 px-4">
                                        <div class="font-semibold text-slate-900">{{ $item->medicine->name }}</div>
                                        <div class="text-[11px] code-data text-slate-500">{{ $item->medicine->code }} · {{ $item->medicine->category }}</div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-semibold text-slate-900">{{ $item->dosage }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $item->instructions ?: '-' }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold code-data text-slate-900">
                                        {{ $item->quantity }} {{ $item->medicine->unit }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center code-data {{ $item->medicine->stock < $item->quantity && ! $isDispensed ? 'text-rose-700 font-bold' : 'text-slate-600' }}">
                                        {{ $item->medicine->stock }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right code-data">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-4 text-right font-semibold code-data text-slate-900">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 border-t border-slate-200 text-xs font-bold">
                                <td colspan="5" class="py-2.5 px-4 text-right text-slate-700">Total Nilai Obat Resep</td>
                                <td class="py-2.5 px-4 text-right code-data text-slate-900">Rp {{ number_format($prescription->totalAmount(), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Form Telaah Farmasi & Tombol Obat Diserahkan --}}
            <div class="bg-white border border-slate-200 rounded p-5">
                <h3 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3 mb-4">
                    Verifikasi Telaah Resep & Konfirmasi Penyerahan Obat (PIO)
                </h3>

                @if($isDispensed)
                    <div class="p-4 rounded border border-emerald-300 bg-emerald-50 text-emerald-950 text-xs space-y-1.5">
                        <div class="font-bold text-sm">Obat Telah Diserahkan kepada Pasien</div>
                        <div>Waktu Penyerahan: <span class="code-data font-semibold">{{ $prescription->dispensed_at?->format('d/m/Y H:i') }} WIB</span></div>
                        <div>Petugas Apoteker: <strong>{{ $prescription->pharmacist?->name ?? '-' }}</strong></div>
                        @if($prescription->pharmacy_notes)
                            <div>Catatan Konseling / PIO: {{ $prescription->pharmacy_notes }}</div>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('pharmacy.dispense', $prescription) }}" class="space-y-4">
                        @csrf
                        <div class="space-y-2.5 text-xs">
                            <label class="flex items-center gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="review_patient" value="1" checked class="w-4 h-4 rounded border-slate-400 text-teal-700">
                                <span><strong>1. Tepat Identitas Pasien:</strong> Nama lengkap, Nomor RM ({{ $patient->rm_number }}), dan tanggal lahir telah dicocokkan.</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="review_drug" value="1" checked class="w-4 h-4 rounded border-slate-400 text-teal-700">
                                <span><strong>2. Tepat Obat & Bebas Kontraindikasi Alergi:</strong> Nama sediaan sesuai resep dokter dan tidak berbenturan dengan riwayat alergi pasien.</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="review_dose" value="1" checked class="w-4 h-4 rounded border-slate-400 text-teal-700">
                                <span><strong>3. Tepat Dosis, Jumlah & Etiket:</strong> Kekuatan sediaan, kuantitas, serta aturan pakai telah diverifikasi dan diberi etiket.</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pelayanan Informasi Obat / PIO (Opsional)</label>
                            <input
                                type="text"
                                name="pharmacy_notes"
                                value="{{ old('pharmacy_notes') }}"
                                placeholder="Contoh: Pasien diedukasi menghabiskan antibiotik dan cara minum obat"
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                            <a href="{{ route('pharmacy.index') }}" class="px-4 py-2.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                                Kembali
                            </a>
                            <button type="submit" class="px-6 py-2.5 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold tracking-wide cursor-pointer">
                                Konfirmasi Obat Diserahkan ke Pasien
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
