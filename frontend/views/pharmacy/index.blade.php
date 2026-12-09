@extends('layouts.app')

@section('title', 'Antrean E-Resep Farmasi IRJ')
@section('page_title', 'Pelayanan E-Resep Instalasi Farmasi')
@section('page_subtitle', 'Daftar resep elektronik yang masuk dari poliklinik, telaah farmasetik, dan konfirmasi penyerahan obat')

@section('header_actions')
    <a href="{{ route('pharmacy.stock') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
        Monitoring Stok Obat &rarr;
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-5">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Total E-Resep Masuk</div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $counts['total'] }}</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Menunggu / Disiapkan</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $counts['menunggu'] }}</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#13A870]"></span>
                <span>Obat Telah Diserahkan</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $counts['diserahkan'] }}</div>
        </div>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-lg p-4 mb-5">
        <form method="GET" action="{{ route('pharmacy.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Resep</label>
                <input type="date" name="date" value="{{ $date }}" class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status Penyerahan</label>
                <select name="status" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected($status === 'menunggu')>Menunggu Telaah</option>
                    <option value="ditelaah" @selected($status === 'ditelaah')>Sedang Disiapkan</option>
                    <option value="diserahkan" @selected($status === 'diserahkan')>Sudah Diserahkan</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Terapkan Filter
                </button>
                <a href="{{ route('pharmacy.index') }}" class="py-2 px-3 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-3 px-4">No. Resep</th>
                        <th class="py-3 px-3">Pasien & Alergi</th>
                        <th class="py-3 px-3">Asal Poli & Dokter</th>
                        <th class="py-3 px-3">Jumlah Item & Nilai Obat</th>
                        <th class="py-3 px-3">Status Resep</th>
                        <th class="py-3 px-4 text-right">Tindakan Farmasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($prescriptions as $presc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-semibold code-data text-slate-900">{{ $presc->prescription_number }}</div>
                                <div class="text-[11px] text-slate-500 code-data">Antrean Poli: {{ $presc->registration->queue_code }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-900">{{ $presc->registration->patient->name }}</div>
                                <div class="text-[11px] text-slate-500 code-data">
                                    {{ $presc->registration->patient->rm_number }} · {{ strtoupper($presc->registration->payment_type) }}
                                </div>
                                @if($presc->registration->patient->allergies)
                                    <span class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[10px] font-semibold text-rose-800">
                                        Alergi: {{ $presc->registration->patient->allergies }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-medium text-slate-800">{{ $presc->registration->polyclinic->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $presc->registration->doctor->name }}</div>
                            </td>
                            <td class="py-3 px-3 code-data">
                                <div class="font-semibold text-slate-900">{{ $presc->items->count() }} item sediaan</div>
                                <div class="text-[11px] text-slate-500">Rp {{ number_format($presc->totalAmount(), 0, ',', '.') }}</div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @php
                                    $pBadge = match($presc->status) {
                                        'menunggu' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'ditelaah' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        'diserahkan' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-block px-2 py-0.5 text-[11px] font-medium capitalize rounded border {{ $pBadge }}">
                                    {{ $presc->status }}
                                </span>
                                @if($presc->dispensed_at)
                                    <div class="text-[11px] code-data text-slate-400 mt-0.5">{{ $presc->dispensed_at->format('H:i') }} WIB</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                @if($presc->status !== 'diserahkan')
                                    <a href="{{ route('pharmacy.show', $presc) }}" class="inline-block px-3 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold">
                                        Telaah & Siapkan Obat
                                    </a>
                                @else
                                    <a href="{{ route('pharmacy.show', $presc) }}" class="inline-block px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                                        Detail Resep
                                    </a>
                                    <a href="{{ route('pharmacy.label', $presc) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium">
                                        Etiket
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-500">Tidak ada antrean E-Resep masuk pada tanggal/status ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
