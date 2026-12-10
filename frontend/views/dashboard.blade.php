@extends('layouts.app')

@section('title', 'Ringkasan Operasional IRJ')
@section('page_title', 'Ringkasan Operasional Rawat Jalan')
@section('page_subtitle', 'Pemantauan alur pelayanan pasien harian lintas unit Loket, Poliklinik, Farmasi, dan Kasir')

@section('content')
    {{-- Kartu Statistik Bersih Tanpa Bingkai Warna-Warni --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 mb-6">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Pasien Terdaftar</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['total_patients']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">Data induk RM</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Kunjungan Hari Ini</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['today_visits']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">Loket & Kiosk APM</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Menunggu Poli</span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['waiting_poli']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">Belum dipanggil</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#0682C9]"></span>
                <span>Sedang Diperiksa</span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['in_progress_poli']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">Skrining / Dokter</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#0B6B8A]"></span>
                <span>Antrean Farmasi</span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['waiting_pharmacy']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">E-Resep diproses</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#13A870]"></span>
                <span>Antrean Kasir</span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 code-data">{{ number_format($stats['pending_billing']) }}</div>
            <div class="mt-1 text-[11px] text-[#13A870] font-medium">{{ $stats['completed_billing'] }} selesai pulang</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Beban Antrean Poliklinik --}}
        <div class="lg:col-span-5 bg-white border border-slate-200/90 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Antrean per Poliklinik</h2>
                <span class="text-xs text-slate-500 code-data">{{ $today }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                            <th class="py-2.5 px-4">Poliklinik</th>
                            <th class="py-2.5 px-3 text-right">Total</th>
                            <th class="py-2.5 px-3 text-right">Tunggu</th>
                            <th class="py-2.5 px-4 text-right">Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($polyclinicSummary as $poli)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $poli->name }}</div>
                                    <div class="text-[11px] text-slate-400 code-data">{{ $poli->code }} ·Kode {{ $poli->queue_prefix }}</div>
                                </td>
                                <td class="py-3 px-3 text-right font-semibold code-data text-slate-900">{{ $poli->today_count }}</td>
                                <td class="py-3 px-3 text-right code-data text-slate-600">{{ $poli->waiting_count }}</td>
                                <td class="py-3 px-4 text-right code-data text-[#13A870] font-semibold">{{ $poli->done_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pergerakan Pasien Hari Ini --}}
        <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Status Kunjungan Pasien Hari Ini</h2>
                <span class="text-xs text-slate-500 code-data">{{ $todayRegistrations->count() }} kunjungan</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                            <th class="py-2.5 px-4">Antrean</th>
                            <th class="py-2.5 px-3">Pasien & No. RM</th>
                            <th class="py-2.5 px-3">Poliklinik</th>
                            <th class="py-2.5 px-3">Penjamin</th>
                            <th class="py-2.5 px-4">Tahap Layanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($todayRegistrations as $reg)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-bold code-data text-[#0B6B8A]">{{ $reg->queue_code }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-medium text-slate-900">{{ $reg->patient->name }}</div>
                                    <div class="text-[11px] text-slate-500 code-data">{{ $reg->patient->rm_number }} · {{ strtoupper($reg->registration_channel) }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="text-slate-800">{{ $reg->polyclinic->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $reg->doctor->name }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    @if($reg->payment_type === 'bpjs')
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded bg-[#EBF5FA] text-[#0B6B8A] border border-[#CBE4EE]">BPJS</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded bg-slate-100 text-slate-700 border border-slate-200">Umum</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @php
                                        $badgeColor = match($reg->status) {
                                            'menunggu' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'diperiksa' => 'bg-sky-50 text-sky-800 border-sky-200',
                                            'selesai' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border {{ $badgeColor }}">
                                        {{ $reg->careStageLabel() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 text-xs">Belum ada registrasi kunjungan pada hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
