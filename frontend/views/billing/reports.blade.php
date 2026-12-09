@extends('layouts.app')

@section('title', 'Laporan Kunjungan & Pendapatan IRJ')
@section('page_title', 'Laporan Kunjungan & Realisasi Pendapatan IRJ')
@section('page_subtitle', 'Rekapitulasi operasional harian, agregasi per poliklinik, penerimaan kasir Umum, dan klaim JKN')

@section('header_actions')
    <div class="flex gap-2">
        <a
            href="{{ route('billing.reports.export', request()->query()) }}"
            class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold"
        >
            Unduh CSV
        </a>
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Laporan A4
        </button>
    </div>
@endsection

@section('content')
    {{-- Kop Surat Resmi Khusus Mode Cetak A4 --}}
    <div class="hidden print:flex items-center gap-4 border-b-2 border-black pb-3 mb-5">
        <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD" class="h-12 w-auto">
        <div>
            <div class="text-base font-bold uppercase">RSUD SEHAT SENTOSA — INSTALASI RAWAT JALAN</div>
            <div class="text-sm font-semibold">LAPORAN REKAPITULASI KUNJUNGAN PASIEN & REALISASI PENDAPATAN / KLAIM</div>
            <div class="text-xs code-data">Periode Tanggal: {{ $startDate }} s/d {{ $endDate }}</div>
        </div>
    </div>

    {{-- Filter Laporan --}}
    <div class="no-print bg-white border border-slate-200/90 rounded-lg p-4 mb-5">
        <form method="GET" action="{{ route('billing.reports') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Unit Poliklinik</label>
                <select name="polyclinic_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="">Seluruh Poliklinik</option>
                    @foreach($polyclinics as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $polyclinicId === (string) $poli->id)>{{ $poli->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Penjamin</label>
                <select name="payment_type" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="">Semua Penjamin</option>
                    <option value="umum" @selected($paymentType === 'umum')>Pasien Umum</option>
                    <option value="bpjs" @selected($paymentType === 'bpjs')>BPJS / JKN</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('billing.reports') }}" class="py-2 px-3 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                    Hari Ini
                </a>
            </div>
        </form>
    </div>

    {{-- Metrik Ringkasan Seragam & Bersih --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Total Kunjungan</div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1.5">{{ number_format($totals['visits']) }} pasien</div>
            <div class="text-[11px] text-slate-500 mt-0.5 code-data">Umum: {{ $totals['umum_visits'] }} · BPJS: {{ $totals['bpjs_visits'] }}</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Pendapatan Lunas (Umum)</div>
            <div class="text-xl font-bold code-data text-[#13A870] mt-1.5">Rp {{ number_format($totals['umum_revenue'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Penerimaan kasir terkonfirmasi</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Nilai Klaim BPJS Terverifikasi</div>
            <div class="text-xl font-bold code-data text-[#0B6B8A] mt-1.5">Rp {{ number_format($totals['bpjs_claim_total'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Siap diajukan klaim JKN</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Tagihan Belum Diselesaikan</div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1.5">Rp {{ number_format($totals['unsettled_total'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Menunggu proses farmasi / kasir</div>
        </div>
    </div>

    {{-- Tabel 1: Rekapitulasi Agregat per Poliklinik --}}
    <div class="bg-white border border-slate-200/90 rounded-lg overflow-hidden mb-6">
        <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">1. Rekapitulasi Kunjungan & Realisasi Biaya per Poliklinik</h2>
            <span class="text-xs code-data text-slate-500">{{ $startDate }} s/d {{ $endDate }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-3 px-4">Unit Poliklinik</th>
                        <th class="py-3 px-3 text-center">Total</th>
                        <th class="py-3 px-3 text-center">Loket / APM</th>
                        <th class="py-3 px-3 text-center">Umum</th>
                        <th class="py-3 px-3 text-center">BPJS</th>
                        <th class="py-3 px-3 text-center">Selesai Poli</th>
                        <th class="py-3 px-3 text-right">Pendapatan Umum</th>
                        <th class="py-3 px-4 text-right">Nilai Klaim BPJS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($perPolyclinic as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900">{{ $row['polyclinic']->name }}</div>
                                <div class="text-[11px] code-data text-slate-400">{{ $row['polyclinic']->code }}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-bold code-data text-slate-900">{{ $row['total_visits'] }}</td>
                            <td class="py-3 px-3 text-center code-data text-slate-600">{{ $row['loket_count'] }} / {{ $row['apm_count'] }}</td>
                            <td class="py-3 px-3 text-center code-data">{{ $row['umum_count'] }}</td>
                            <td class="py-3 px-3 text-center code-data text-[#0B6B8A] font-medium">{{ $row['bpjs_count'] }}</td>
                            <td class="py-3 px-3 text-center code-data">{{ $row['completed_poli'] }}</td>
                            <td class="py-3 px-3 text-right code-data font-medium text-slate-900">Rp {{ number_format($row['umum_revenue'], 0, ',', '.') }}</td>
                            <td class="py-3 px-4 text-right code-data font-medium text-[#0B6B8A]">Rp {{ number_format($row['bpjs_claim_value'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel 2: Daftar Rincian Kunjungan Pasien --}}
    <div class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
        <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">2. Rincian Kunjungan Pasien Harian</h2>
            <span class="text-xs code-data text-slate-500">{{ $registrations->count() }} kunjungan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-3 px-4">Tanggal & Antrean</th>
                        <th class="py-3 px-3">No. RM & Nama Pasien</th>
                        <th class="py-3 px-3">Poliklinik & Dokter</th>
                        <th class="py-3 px-3">ICD-10</th>
                        <th class="py-3 px-3">Penjamin</th>
                        <th class="py-3 px-3 text-right">Total Tagihan</th>
                        <th class="py-3 px-4">Status Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($registrations as $reg)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 code-data whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $reg->registration_date->format('d/m/Y') }} · {{ $reg->queue_code }}</div>
                                <div class="text-[11px] text-slate-400 uppercase">{{ $reg->registration_channel }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-900">{{ $reg->patient->name }}</div>
                                <div class="text-[11px] code-data text-slate-500">{{ $reg->patient->rm_number }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="text-slate-900">{{ $reg->polyclinic->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $reg->doctor->name }}</div>
                            </td>
                            <td class="py-3 px-3 code-data font-semibold text-[#0B6B8A]">
                                {{ $reg->medicalRecord?->icd10_code ?: '-' }}
                            </td>
                            <td class="py-3 px-3 uppercase font-medium text-slate-700">
                                {{ $reg->payment_type }}
                            </td>
                            <td class="py-3 px-3 text-right code-data font-semibold text-slate-900">
                                Rp {{ number_format((float) ($reg->billing?->grand_total ?? ((float) $reg->polyclinic->registration_fee + (float) $reg->doctor->consultation_fee)), 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-xs text-slate-600">{{ $reg->careStageLabel() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">Tidak ada data kunjungan pada rentang tanggal yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="hidden print:flex justify-end pt-8 text-xs">
        <div class="text-center w-64">
            <div class="mb-14">Mengetahui, Petugas Kasir & Pelaporan IRJ</div>
            <div class="font-bold underline">{{ auth()->user()->name }}</div>
        </div>
    </div>
@endsection
