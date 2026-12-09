@extends('layouts.app')

@section('title', 'Etiket Obat ' . $prescription->prescription_number)
@section('page_title', 'Cetak Etiket Obat Pasien Rawat Jalan')

@section('header_actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
            Cetak Semua Etiket
        </button>
        <a href="{{ route('pharmacy.show', $prescription) }}" class="px-3 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
            Kembali
        </a>
    </div>
@endsection

@section('content')
    <div class="max-w-2xl mx-auto grid grid-cols-1 sm:grid-cols-2 gap-4 print-surface">
        @foreach($prescription->items as $item)
            <div class="bg-white border-2 border-slate-900 rounded p-4 text-xs">
                <div class="text-center border-b border-slate-400 pb-2 mb-2">
                    <div class="font-bold uppercase text-[11px]">INSTALASI FARMASI — RSUD SEHAT SENTOSA</div>
                    <div class="text-[10px] code-data text-slate-600">{{ $prescription->prescription_number }} · Tgl {{ now()->format('d/m/Y') }}</div>
                </div>
                <div class="flex justify-between mb-2">
                    <span class="font-bold">{{ $prescription->registration->patient->name }}</span>
                    <span class="code-data font-semibold">{{ $prescription->registration->patient->rm_number }}</span>
                </div>
                <div class="py-2 border-y border-dashed border-slate-300 my-2">
                    <div class="font-bold text-slate-900">{{ $item->medicine->name }}</div>
                    <div class="code-data text-[11px] text-slate-600">Jumlah: {{ $item->quantity }} {{ $item->medicine->unit }}</div>
                    <div class="mt-1.5 text-sm font-bold text-slate-900">{{ $item->dosage }}</div>
                    <div class="text-[11px] font-medium text-slate-700">{{ $item->instructions ?: 'Sesudah makan' }}</div>
                </div>
                <div class="text-[10px] text-center font-semibold uppercase tracking-wider text-slate-600">
                    Semoga Lekas Sembuh
                </div>
            </div>
        @endforeach
    </div>
@endsection
