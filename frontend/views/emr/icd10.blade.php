@extends('layouts.app')

@section('title', 'Katalog Diagnosa ICD-10')
@section('page_title', 'Referensi Katalog Kode Diagnosa ICD-10 Rawat Jalan')
@section('page_subtitle', 'Daftar standar kode penyakit WHO ICD-10 untuk keseragaman asesmen medis poliklinik dan verifikasi klaim JKN')

@section('header_actions')
    <a href="{{ route('emr.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
        &larr; Kembali ke Antrean EMR
    </a>
@endsection

@section('content')
    <div class="bg-white border border-slate-200/90 rounded-lg p-4 mb-5">
        <form method="GET" action="{{ route('emr.icd10') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Cari Kode atau Nama Diagnosa (Indonesia / Inggris)</label>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Contoh: J06.9, Hipertensi, Diabetes, Gastritis..."
                    class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]"
                >
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelompok Bab ICD-10</label>
                <select name="chapter" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="">Semua Bab (A–Z)</option>
                    @foreach(['A' => 'A — Penyakit Infeksi', 'E' => 'E — Endokrin & Metabolik', 'G' => 'G — Sistem Saraf', 'H' => 'H — Mata & Telinga', 'I' => 'I — Kardiovaskular', 'J' => 'J — Sistem Pernapasan', 'K' => 'K — Pencernaan & Gigi', 'L' => 'L — Kulit', 'M' => 'M — Muskuloskeletal', 'N' => 'N — Genitourinari', 'R' => 'R — Gejala Umum'] as $ch => $label)
                        <option value="{{ $ch }}" @selected($chapter === $ch)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Cari ICD-10
                </button>
                <a href="{{ route('emr.icd10') }}" class="py-2 px-3 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
        <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Daftar Kode Diagnosa Tersedia</h2>
            <span class="text-xs code-data text-slate-500">{{ $codes->count() }} kode referensi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 font-semibold text-slate-500 bg-slate-50/70">
                        <th class="py-3 px-4 w-28">Kode ICD-10</th>
                        <th class="py-3 px-3">Nama Diagnosa Klinis (Bahasa Indonesia)</th>
                        <th class="py-3 px-3">Terminologi Internasional (WHO)</th>
                        <th class="py-3 px-4 text-center w-32">Frekuensi Kasus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($codes as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <span class="inline-block px-2 py-0.5 rounded bg-[#EBF5FA] text-[#0B6B8A] border border-[#CBE4EE] font-bold code-data">
                                    {{ $item->code }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-900">{{ $item->name_id }}</td>
                            <td class="py-3 px-3 text-slate-500 italic">{{ $item->name_en ?: '-' }}</td>
                            <td class="py-3 px-4 text-center code-data font-semibold text-slate-700">
                                {{ (int) ($usageCounts[$item->code] ?? 0) }} kasus
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-500">Kode diagnosa ICD-10 tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
