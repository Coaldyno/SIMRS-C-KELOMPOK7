@extends('layouts.app')

@section('title', 'Rincian Tagihan ' . $billing->invoice_number)
@section('page_title', 'Rincian Tagihan Kunjungan & Penyelesaian Administrasi')
@section('page_subtitle', 'Nomor Tagihan: ' . $billing->invoice_number . ' · Pasien: ' . $registration->patient->name)

@section('header_actions')
    <div class="flex gap-2">
        <a href="{{ route('billing.print', $registration) }}" target="_blank" class="px-3.5 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold">
            Cetak Kuitansi / Bukti Klaim
        </a>
        <a href="{{ route('billing.index') }}" class="px-3 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
            &larr; Daftar Kasir
        </a>
    </div>
@endsection

@section('content')
    @php
        $mr = $registration->medicalRecord;
        $prescriptions = $registration->prescriptions;
        $pendingPresc = $prescriptions->firstWhere('status', '!=', 'diserahkan');
        $isReady = $registration->isReadyForBilling();
        $isSettled = in_array($billing->status, ['lunas', 'klaim_terverifikasi'], true);
    @endphp

    @if(! $isReady)
        <div class="mb-5 px-4 py-3 rounded border border-amber-300 bg-amber-50 text-amber-950 text-xs font-medium">
            <strong>Perhatian:</strong> Pasien ini memiliki E-Resep (<strong>{{ $pendingPresc?->prescription_number }}</strong>) yang masih berstatus
            <strong class="uppercase">{{ $pendingPresc?->status }}</strong> di Depo Farmasi IRJ. Penyelesaian akhir Kasir/Klaim dapat dilakukan setelah seluruh resep obat diserahkan oleh apoteker.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Rincian Perhitungan Otomatis Komponen Biaya --}}
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Kalkulasi Rincian Biaya Pelayanan Rawat Jalan</h2>
                    <div class="text-[11px] text-slate-500 code-data">{{ $registration->registration_number }} · {{ $registration->registration_date->format('d/m/Y') }}</div>
                </div>
                <span class="px-2.5 py-1 rounded border text-xs font-bold uppercase {{ $registration->payment_type === 'bpjs' ? 'bg-teal-50 text-teal-800 border-teal-200' : 'bg-slate-100 text-slate-800 border-slate-300' }}">
                    Penjamin: {{ $registration->payment_type }}
                </span>
            </div>

            <div class="p-5">
                {{-- Ringkasan Identitas & Medis --}}
                <div class="grid grid-cols-2 gap-4 text-xs pb-4 mb-4 border-b border-slate-200">
                    <div class="space-y-1">
                        <div><span class="text-slate-500">Pasien:</span> <strong>{{ $registration->patient->name }}</strong></div>
                        <div><span class="text-slate-500">No. RM:</span> <span class="code-data font-semibold">{{ $registration->patient->rm_number }}</span></div>
                        <div><span class="text-slate-500">NIK:</span> <span class="code-data">{{ $registration->patient->nik }}</span></div>
                    </div>
                    <div class="space-y-1">
                        <div><span class="text-slate-500">Unit Poli:</span> <strong>{{ $registration->polyclinic->name }}</strong></div>
                        <div><span class="text-slate-500">Dokter:</span> <strong>{{ $registration->doctor->name }}</strong></div>
                        <div>
                            <span class="text-slate-500">ICD-10:</span>
                            <span class="code-data font-bold text-teal-800">{{ $mr?->icd10_code ?: '-' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Tabel Komponen Tagihan --}}
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b-2 border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-2">Komponen Biaya Layanan</th>
                            <th class="py-2 text-center">Volume</th>
                            <th class="py-2 text-right">Tarif Satuan</th>
                            <th class="py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2.5">
                                <div class="font-semibold text-slate-900">1. Administrasi & Karcis Pendaftaran Poliklinik</div>
                                <div class="text-[11px] text-slate-500">{{ $registration->polyclinic->name }} ({{ $registration->registration_channel }})</div>
                            </td>
                            <td class="py-2.5 text-center code-data">1x</td>
                            <td class="py-2.5 text-right code-data">Rp {{ number_format((float) $billing->registration_fee, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right font-semibold code-data">Rp {{ number_format((float) $billing->registration_fee, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="py-2.5">
                                <div class="font-semibold text-slate-900">2. Jasa Konsultasi & Pemeriksaan Dokter</div>
                                <div class="text-[11px] text-slate-500">{{ $registration->doctor->name }} ({{ $registration->doctor->specialization }})</div>
                            </td>
                            <td class="py-2.5 text-center code-data">1x</td>
                            <td class="py-2.5 text-right code-data">Rp {{ number_format((float) $billing->consultation_fee, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right font-semibold code-data">Rp {{ number_format((float) $billing->consultation_fee, 0, ',', '.') }}</td>
                        </tr>

                        {{-- Rincian Obat Farmasi (Mendukung Multi-Resep / Resep Susulan) --}}
                        <tr class="bg-slate-50/70">
                            <td colspan="4" class="py-2 px-2 font-semibold text-slate-700">
                                3. Rincian Obat Instalasi Farmasi IRJ
                                @if($prescriptions->isNotEmpty())
                                    <span class="code-data text-[11px] text-slate-500">({{ $prescriptions->count() }} E-Resep)</span>
                                @endif
                            </td>
                        </tr>

                        @if($prescriptions->isNotEmpty())
                            @foreach($prescriptions as $rx)
                                <tr class="bg-slate-50/40">
                                    <td colspan="4" class="py-1.5 pl-4 text-[11px] font-semibold text-[#0B6B8A] code-data">
                                        {{ $rx->prescription_number }} · Status: {{ strtoupper($rx->status) }}
                                    </td>
                                </tr>
                                @foreach($rx->items as $item)
                                    <tr>
                                        <td class="py-2 pl-6">
                                            <div class="text-slate-800">{{ $item->medicine->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $item->dosage }}</div>
                                        </td>
                                        <td class="py-2 text-center code-data">{{ $item->quantity }} {{ $item->medicine->unit }}</td>
                                        <td class="py-2 text-right code-data">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                        <td class="py-2 text-right code-data font-medium">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3" class="py-2 pl-4 text-slate-500 italic">Tidak ada resep obat pada kunjungan ini</td>
                                <td class="py-2 text-right code-data">Rp 0</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-900 bg-slate-50">
                            <td colspan="3" class="py-3 px-2 text-sm font-bold text-slate-900">TOTAL TAGIHAN KUNJUNGAN</td>
                            <td class="py-3 text-right text-base font-bold code-data text-slate-900">
                                Rp {{ number_format((float) $billing->grand_total, 0, ',', '.') }}
                            </td>
                        </tr>
                        @if($registration->payment_type === 'bpjs')
                            <tr class="bg-teal-50/70 border-t border-teal-200 text-xs">
                                <td colspan="3" class="py-2 px-2 font-semibold text-teal-900">Beban Bayar Pasien (Ditanggung Program JKN / BPJS Kesehatan)</td>
                                <td class="py-2 text-right font-bold code-data text-teal-900">Rp 0</td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Kolom Kanan: Eksekusi Pembayaran Umum ATAU Verifikasi Klaim BPJS --}}
        <div class="lg:col-span-5 bg-white border border-slate-200 rounded p-5">
            @if($isSettled)
                <div class="p-4 rounded border border-emerald-300 bg-emerald-50 text-emerald-950 text-xs space-y-2">
                    <div class="text-sm font-bold uppercase tracking-wide">
                        {{ $billing->status === 'lunas' ? 'Pembayaran Kasir Telah Lunas' : 'Berkas Klaim BPJS/JKN Terverifikasi' }}
                    </div>
                    <div class="flex justify-between border-t border-emerald-200 pt-2">
                        <span>Waktu Penyelesaian:</span>
                        <span class="code-data font-semibold">{{ $billing->paid_at?->format('d/m/Y H:i') }} WIB</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Petugas Kasir / Klaim:</span>
                        <span class="font-semibold">{{ $billing->cashier?->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Metode Penyelesaian:</span>
                        <span class="font-bold uppercase">{{ str_replace('_', ' ', $billing->payment_method) }}</span>
                    </div>
                    @if($billing->status === 'lunas')
                        <div class="flex justify-between">
                            <span>Nominal Diterima:</span>
                            <span class="code-data font-semibold">Rp {{ number_format((float) $billing->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Uang Kembalian:</span>
                            <span class="code-data font-bold">Rp {{ number_format((float) $billing->change_amount, 0, ',', '.') }}</span>
                        </div>
                    @elseif($billing->claim_notes)
                        <div class="pt-1 border-t border-emerald-200">
                            <span>Catatan Klaim:</span> {{ $billing->claim_notes }}
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('billing.print', $registration) }}" target="_blank" class="flex-1 text-center py-2.5 px-4 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
                        Cetak Kuitansi / Lembar Klaim
                    </a>
                </div>
            @elseif($registration->payment_type === 'umum')
                {{-- Form Pembayaran Kasir Pasien Umum --}}
                <div class="border-b border-slate-200 pb-3 mb-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Penyelesaian Administrasi Umum</div>
                    <h3 class="text-sm font-bold text-slate-900">Penerimaan Pembayaran Kasir</h3>
                </div>

                <form method="POST" action="{{ route('billing.pay', $registration) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-600">*</span></label>
                        <select name="payment_method" class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white font-medium">
                            <option value="tunai">Tunai (Cash Loket Kasir)</option>
                            <option value="qris">QRIS Rumah Sakit</option>
                            <option value="debit">Kartu Debit / Mesin EDC</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Uang Diterima (Rp) <span class="text-rose-600">*</span></label>
                        <input
                            type="number"
                            id="paid_amount_input"
                            name="paid_amount"
                            value="{{ old('paid_amount', (int) $billing->grand_total) }}"
                            min="{{ (int) $billing->grand_total }}"
                            step="500"
                            required
                            oninput="recalcChange()"
                            class="w-full px-3 py-2.5 text-base font-bold code-data border-2 border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button type="button" onclick="setPaid({{ (int) $billing->grand_total }})" class="px-2.5 py-1 rounded border border-slate-300 text-[11px] font-semibold hover:bg-slate-100 cursor-pointer">
                                Uang Pas
                            </button>
                            @foreach([100000, 150000, 200000, 300000] as $nom)
                                @if($nom >= (float) $billing->grand_total)
                                    <button type="button" onclick="setPaid({{ $nom }})" class="px-2.5 py-1 rounded border border-slate-300 text-[11px] code-data hover:bg-slate-100 cursor-pointer">
                                        Rp {{ number_format($nom, 0, ',', '.') }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="p-3.5 rounded bg-slate-50 border border-slate-200 flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-600">Estimasi Uang Kembalian</span>
                        <span id="change_display" class="text-base font-bold code-data text-teal-800">Rp 0</span>
                    </div>

                    <button
                        type="submit"
                        @disabled(! $isReady)
                        class="w-full py-2.5 px-4 rounded bg-teal-700 hover:bg-teal-800 disabled:bg-slate-300 text-white text-xs font-bold tracking-wide cursor-pointer"
                    >
                        PROSES PEMBAYARAN LUNAS & PASIEN PULANG
                    </button>
                </form>
            @else
                {{-- Form Verifikasi Klaim BPJS / JKN --}}
                <div class="border-b border-slate-200 pb-3 mb-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-teal-700">Pemberkasan Klaim JKN Rawat Jalan</div>
                    <h3 class="text-sm font-bold text-slate-900">Verifikasi Kelengkapan SEP & Diagnosa ICD-10</h3>
                </div>

                <form method="POST" action="{{ route('billing.verify-claim', $registration) }}" class="space-y-4">
                    @csrf

                    <div class="p-3 rounded bg-slate-50 border border-slate-200 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Kartu JKN:</span>
                            <span class="code-data font-semibold">{{ $registration->patient->bpjs_number ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Rujukan / SKDP:</span>
                            <span class="code-data font-semibold">{{ $registration->referral_number ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Diagnosa ICD-10 Dokter:</span>
                            <span class="code-data font-bold text-teal-800">{{ $mr?->icd10_code ?: 'BELUM DIISI' }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SEP (Surat Eligibilitas Peserta) <span class="text-rose-600">*</span></label>
                        <input
                            type="text"
                            name="sep_number"
                            value="{{ old('sep_number', $registration->sep_number) }}"
                            required
                            class="w-full px-3 py-2 text-xs code-data font-bold border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>

                    <div class="space-y-2 text-xs">
                        <label class="flex items-start gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="sep_verified" value="1" checked class="mt-0.5 rounded border-slate-400 text-teal-700">
                            <span><strong>1. Berkas SEP & Rujukan Valid:</strong> Nomor SEP aktif, sidik jari sesuai, dan rujukan FKTP/Kontrol lengkap.</span>
                        </label>
                        <label class="flex items-start gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="icd10_verified" value="1" @checked((bool) $mr?->icd10_code) class="mt-0.5 rounded border-slate-400 text-teal-700">
                            <span><strong>2. Koding Diagnosa ICD-10 Lengkap:</strong> Kode <code>{{ $mr?->icd10_code ?: '-' }}</code> telah sesuai dengan catatan SOAP dokter.</span>
                        </label>
                        <label class="flex items-start gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="resume_verified" value="1" checked class="mt-0.5 rounded border-slate-400 text-teal-700">
                            <span><strong>3. Kesesuaian Tarif Layanan & Resep:</strong> Bukti pelayanan poli dan rincian obat siap diajukan klaim INA-CBGs.</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikator Klaim (Opsional)</label>
                        <input
                            type="text"
                            name="claim_notes"
                            value="{{ old('claim_notes') }}"
                            placeholder="Contoh: Berkas lengkap siap grouping INA-CBGs Rawat Jalan"
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded"
                        >
                    </div>

                    <button
                        type="submit"
                        @disabled(! $isReady)
                        class="w-full py-2.5 px-4 rounded bg-teal-700 hover:bg-teal-800 disabled:bg-slate-300 text-white text-xs font-bold tracking-wide cursor-pointer"
                    >
                        SAHKAN VERIFIKASI KLAIM BPJS & PASIEN PULANG
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const grandTotal = {{ (float) $billing->grand_total }};

    function setPaid(amount) {
        const input = document.getElementById('paid_amount_input');
        if (!input) return;
        input.value = amount;
        recalcChange();
    }

    function recalcChange() {
        const input = document.getElementById('paid_amount_input');
        const out = document.getElementById('change_display');
        if (!input || !out) return;
        const paid = parseFloat(input.value || '0');
        const diff = Math.max(0, paid - grandTotal);
        out.textContent = 'Rp ' + diff.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', recalcChange);
</script>
@endpush
