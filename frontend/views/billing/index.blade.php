@extends('layouts.app')

@section('title', 'Kasir & Verifikasi Klaim JKN')
@section('page_title', 'Kasir Rawat Jalan & Verifikasi Klaim JKN')
@section('page_subtitle', 'Penyelesaian tagihan pasien Umum serta verifikasi berkas SEP & diagnosa ICD-10 peserta BPJS')

@section('header_actions')
    <a href="{{ route('billing.reports') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
        Buka Laporan Kunjungan &rarr;
    </a>
@endsection

@section('content')
    {{-- Kartu Ringkasan Bersih --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mb-5">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Menunggu Bayar (Umum)</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1.5">{{ $summary['pending_umum'] }} pasien</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Selesai periksa poliklinik</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#0B6B8A]"></span>
                <span>Menunggu Verifikasi BPJS</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1.5">{{ $summary['pending_bpjs'] }} berkas</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pemeriksaan SEP & ICD-10</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#13A870]"></span>
                <span>Administrasi Selesai</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1.5">{{ $summary['settled_count'] }} kunjungan</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Lunas / Klaim terverifikasi</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Penerimaan Kasir Umum</div>
            <div class="text-xl font-bold code-data text-[#0B6B8A] mt-1.5">Rp {{ number_format($summary['cash_collected'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Tanggal {{ $date }}</div>
        </div>
    </div>

    {{-- Tab & Filter Tanggal --}}
    <div class="bg-white border border-slate-200/90 rounded-lg p-3.5 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5">
            @php
                $tabs = [
                    'all' => 'Semua Kunjungan',
                    'umum' => 'Antrean Umum',
                    'bpjs' => 'Antrean Klaim BPJS',
                    'selesai' => 'Selesai',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('billing.index', ['date' => $date, 'tab' => $key]) }}"
                    class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $tab === $key ? 'bg-[#EBF5FA] text-[#0B6B8A] border border-[#CBE4EE]' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('billing.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-1.5 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            <button type="submit" class="px-3.5 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                Tampilkan
            </button>
        </form>
    </div>

    {{-- Tabel Antrean Tagihan & Klaim --}}
    <div class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-3 px-4">No. Tagihan / Antrean</th>
                        <th class="py-3 px-3">Pasien & No. RM</th>
                        <th class="py-3 px-3">Poliklinik & Diagnosa</th>
                        <th class="py-3 px-3">Penjamin</th>
                        <th class="py-3 px-3">Status Layanan</th>
                        <th class="py-3 px-3 text-right">Total Biaya</th>
                        <th class="py-3 px-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($registrations as $reg)
                        @php
                            $bill = $reg->billing;
                            $estimatedTotal = $bill
                                ? (float) $bill->grand_total
                                : (float) $reg->polyclinic->registration_fee + (float) $reg->doctor->consultation_fee;
                            $waitingPharmacy = $reg->prescription && $reg->prescription->status !== 'diserahkan';
                            $isSettled = $bill && in_array($bill->status, ['lunas', 'klaim_terverifikasi'], true);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-semibold code-data text-slate-900">{{ $bill?->invoice_number ?? 'DRAF-'.$reg->queue_code }}</div>
                                <div class="text-[11px] code-data text-slate-500">Antrean {{ $reg->queue_code }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-900">{{ $reg->patient->name }}</div>
                                <div class="text-[11px] code-data text-slate-500">{{ $reg->patient->rm_number }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-medium text-slate-900">{{ $reg->polyclinic->name }}</div>
                                @if($reg->medicalRecord?->icd10_code)
                                    <div class="text-[11px] text-slate-600">
                                        <span class="code-data font-semibold text-[#0B6B8A]">{{ $reg->medicalRecord->icd10_code }}</span>
                                        — {{ \Illuminate\Support\Str::limit($reg->medicalRecord->diagnosis_name, 34) }}
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400">Belum ada diagnosa akhir</div>
                                @endif
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($reg->payment_type === 'bpjs')
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded bg-[#EBF5FA] text-[#0B6B8A] border border-[#CBE4EE]">BPJS</span>
                                    <div class="text-[11px] code-data text-slate-500 mt-0.5">{{ $reg->sep_number ?: 'SEP belum ada' }}</div>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded bg-slate-100 text-slate-700 border border-slate-200">Umum</span>
                                    @if($reg->registration_fee_paid)
                                        <div class="text-[11px] text-emerald-700 font-medium mt-0.5">Karcis tercatat</div>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if($reg->status !== 'selesai')
                                    <span class="inline-block px-2 py-0.5 text-[11px] rounded border bg-sky-50 text-sky-800 border-sky-200">
                                        Di Poliklinik ({{ $reg->status }})
                                    </span>
                                @elseif($waitingPharmacy)
                                    <span class="inline-block px-2 py-0.5 text-[11px] rounded border bg-amber-50 text-amber-800 border-amber-200">
                                        Menunggu Obat Farmasi
                                    </span>
                                @elseif($isSettled)
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-semibold rounded border bg-emerald-50 text-emerald-800 border-emerald-200">
                                        {{ $bill->status === 'lunas' ? 'Lunas' : 'Klaim Terverifikasi' }}
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-slate-100 text-slate-700 border-slate-200">
                                        {{ $reg->prescription ? 'Obat Diserahkan · Siap Kasir' : 'Tanpa Resep · Siap Kasir' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-bold code-data text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($estimatedTotal, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                @if($reg->status !== 'selesai')
                                    @if($reg->payment_type === 'umum' && ! $reg->registration_fee_paid)
                                        <form method="POST" action="{{ route('billing.registration-fee.pay', $reg) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium cursor-pointer">
                                                Catat Karcis
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">Menunggu Poli</span>
                                    @endif
                                @elseif($waitingPharmacy)
                                    <a href="{{ route('billing.show', $reg) }}" class="inline-block px-2.5 py-1 rounded-md border border-amber-300 text-amber-900 bg-amber-50 hover:bg-amber-100 font-medium">
                                        Lihat Rincian
                                    </a>
                                @elseif(! $isSettled)
                                    <a href="{{ route('billing.show', $reg) }}" class="inline-block px-3 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold">
                                        {{ $reg->payment_type === 'bpjs' ? 'Verifikasi Klaim' : 'Proses Bayar' }}
                                    </a>
                                @else
                                    <a href="{{ route('billing.show', $reg) }}" class="inline-block px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                                        Detail
                                    </a>
                                    <a href="{{ route('billing.print', $reg) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                                        Kuitansi
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-500">Tidak ada data tagihan/klaim kunjungan untuk filter tersebut.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
