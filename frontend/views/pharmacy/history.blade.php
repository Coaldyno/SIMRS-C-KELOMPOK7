@extends('layouts.app')

@section('title', 'Rekap Penyerahan Obat Farmasi')
@section('page_title', 'Riwayat & Rekapitulasi Pengeluaran Obat Rawat Jalan')
@section('page_subtitle', 'Laporan pelayanan kefarmasian, pemakaian sediaan obat terbanyak, dan nilai obat terealisasi')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Rekap Farmasi
        </button>
        <a href="{{ route('pharmacy.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
            &larr; Antrean E-Resep
        </a>
    </div>
@endsection

@section('content')
    <div class="no-print bg-white border border-slate-200/90 rounded-lg p-4 mb-5">
        <form method="GET" action="{{ route('pharmacy.history') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal Penyerahan</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal Penyerahan</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Tampilkan Rekap
                </button>
                <a href="{{ route('pharmacy.history') }}" class="py-2 px-3 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                    7 Hari Terakhir
                </a>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-5">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Total Resep Terealisasi</div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ number_format($metrics['prescriptions_count']) }} lembar</div>
            <div class="text-[11px] text-slate-400 mt-0.5 code-data">Periode {{ $startDate }} s/d {{ $endDate }}</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Total Kuantitas Obat Keluar</div>
            <div class="text-xl font-bold code-data text-[#0B6B8A] mt-1">{{ number_format($metrics['total_items_qty']) }} satuan</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Akumulasi seluruh sediaan</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Nilai Pemakaian Obat</div>
            <div class="text-xl font-bold code-data text-[#13A870] mt-1">Rp {{ number_format($metrics['total_drug_value'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Umum & Klaim JKN</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 bg-white border border-slate-200/90 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">Pemakaian Sediaan Obat Terbanyak</h2>
            </div>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-2.5 px-4">Nama Obat</th>
                        <th class="py-2.5 px-3 text-center">Qty Keluar</th>
                        <th class="py-2.5 px-4 text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topMedicines as $top)
                        <tr>
                            <td class="py-2.5 px-4">
                                <div class="font-semibold text-slate-900">{{ $top->medicine?->name ?? '-' }}</div>
                                <div class="text-[11px] code-data text-slate-400">{{ $top->medicine?->code }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center font-bold code-data">{{ (int) $top->total_qty }}</td>
                            <td class="py-2.5 px-4 text-right code-data">Rp {{ number_format((float) $top->total_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-slate-500">Belum ada data pemakaian obat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Resep Telah Diserahkan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 font-semibold text-slate-500 bg-slate-50/70">
                            <th class="py-2.5 px-4">Waktu & No. Resep</th>
                            <th class="py-2.5 px-3">Pasien & Poliklinik</th>
                            <th class="py-2.5 px-3 text-right">Nilai Obat</th>
                            <th class="py-2.5 px-4 text-right no-print">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($dispensedPrescriptions as $dp)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-4 code-data whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $dp->prescription_number }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $dp->dispensed_at?->format('d/m/Y H:i') }} WIB</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-900">{{ $dp->registration->patient->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $dp->registration->polyclinic->name }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right code-data font-semibold">
                                    Rp {{ number_format($dp->totalAmount(), 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-4 text-right no-print">
                                    <a href="{{ route('pharmacy.receipt', $dp) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                                        Cetak PIO
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500">Belum ada riwayat resep diserahkan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
