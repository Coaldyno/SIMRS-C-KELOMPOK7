@extends('layouts.app')

@section('title', 'Data Master Pasien')
@section('page_title', 'Master Indeks Utama Pasien (KIUP)')
@section('page_subtitle', 'Pencarian Nomor Rekam Medis (No. RM), verifikasi identitas KTP/BPJS, dan histori pasien rawat jalan')

@section('header_actions')
    <a href="{{ route('patients.create') }}" class="px-3.5 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors">
        + Tambah Pasien Baru
    </a>
@endsection

@section('content')
    <div class="bg-white border border-slate-200 rounded p-4 mb-5">
        <form method="GET" action="{{ route('patients.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari berdasarkan No. RM (RM-2026-0001), NIK KTP, No. Kartu BPJS, Nama, atau No. HP..."
                class="flex-1 px-3.5 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
            >
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Cari Pasien
                </button>
                @if($search !== '')
                    <a href="{{ route('patients.index') }}" class="px-3.5 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                        <th class="py-2.5 px-4">No. RM</th>
                        <th class="py-2.5 px-3">Nama Pasien & Alergi</th>
                        <th class="py-2.5 px-3">NIK KTP & No. BPJS</th>
                        <th class="py-2.5 px-3">L/P · Usia</th>
                        <th class="py-2.5 px-3">Kontak & Alamat</th>
                        <th class="py-2.5 px-3 text-center">Kunjungan</th>
                        <th class="py-2.5 px-4 text-right">Tindakan Loket</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($patients as $pat)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-4 font-bold code-data text-slate-900 whitespace-nowrap">{{ $pat->rm_number }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-slate-900">{{ $pat->name }}</div>
                                @if($pat->allergies)
                                    <div class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[10px] font-semibold text-rose-800">
                                        Alergi: {{ $pat->allergies }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 code-data">
                                <div class="text-slate-800">NIK: {{ $pat->nik }}</div>
                                <div class="text-[11px] text-teal-800">{{ $pat->bpjs_number ? 'JKN: '.$pat->bpjs_number : 'Non-JKN / Umum' }}</div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="font-semibold">{{ $pat->gender }}</span> · {{ $pat->ageLabel() }}
                                <div class="text-[11px] text-slate-500 code-data">{{ $pat->birth_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="py-2.5 px-3 max-w-xs">
                                <div class="code-data text-slate-700">{{ $pat->phone ?: '-' }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $pat->address }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center code-data font-semibold">{{ $pat->registrations_count }}x</td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('registrations.create', ['patient_id' => $pat->id]) }}" class="inline-block px-2.5 py-1 rounded bg-teal-700 hover:bg-teal-800 text-white font-semibold">
                                    Daftar Poli
                                </a>
                                <a href="{{ route('patients.show', $pat) }}" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                    Rekam Medis
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500 text-xs">
                                Data pasien tidak ditemukan. Silakan gunakan tombol <strong>+ Tambah Pasien Baru</strong> untuk menerbitkan Nomor RM.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($patients->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $patients->links() }}
            </div>
        @endif
    </div>
@endsection
