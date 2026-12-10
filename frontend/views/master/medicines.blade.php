@extends('layouts.app')

@section('title', 'Master Obat & Tarif')
@section('page_title', 'Master Formularium Obat & Stok Farmasi IRJ')
@section('page_subtitle', 'Referensi sediaan obat, harga satuan penagihan, dan ketersediaan stok Depo Farmasi Rawat Jalan')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    {{ $editMedicine ? 'Ubah Data Obat' : 'Tambah Item Obat' }}
                </h2>
                @if($editMedicine)
                    <a href="{{ route('master.medicines.index') }}" class="text-xs text-slate-500 hover:text-slate-800">Batal Ubah</a>
                @endif
            </div>

            <form
                method="POST"
                action="{{ $editMedicine ? route('master.medicines.update', $editMedicine) : route('master.medicines.store') }}"
                class="space-y-3.5"
            >
                @csrf
                @if($editMedicine)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Obat</label>
                        <input
                            type="text"
                            name="code"
                            value="{{ old('code', $editMedicine?->code) }}"
                            required
                            placeholder="OBT-017"
                            class="w-full px-3 py-2 text-xs code-data uppercase border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan Sediaan</label>
                        <input
                            type="text"
                            name="unit"
                            value="{{ old('unit', $editMedicine?->unit ?? 'Tablet') }}"
                            required
                            placeholder="Tablet / Kapsul / Botol"
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Sediaan Obat & Kekuatan</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $editMedicine?->name) }}"
                        required
                        placeholder="Ciprofloxacin 500 mg"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan Farmakologi</label>
                    <input
                        type="text"
                        name="category"
                        value="{{ old('category', $editMedicine?->category ?? 'Umum') }}"
                        required
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Satuan (Rp)</label>
                        <input
                            type="number"
                            name="price"
                            value="{{ old('price', $editMedicine ? (int) $editMedicine->price : 2000) }}"
                            min="0"
                            step="100"
                            required
                            class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Depo IRJ</label>
                        <input
                            type="number"
                            name="stock"
                            value="{{ old('stock', $editMedicine ? $editMedicine->stock : 100) }}"
                            min="0"
                            required
                            class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-700 pt-1">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $editMedicine ? $editMedicine->is_active : true))
                        class="rounded border-slate-300 text-teal-700 focus:ring-teal-700"
                    >
                    <span>Tersedia di E-Resep Dokter</span>
                </label>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2 px-4 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors cursor-pointer">
                        {{ $editMedicine ? 'Perbarui Data Obat' : 'Tambahkan Obat' }}
                    </button>
                </div>
            </form>
        </div>

    <div class="lg:col-span-8 bg-white border border-slate-200 rounded overflow-hidden">
         <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
             <h2 class="text-sm font-semibold text-slate-800">Daftar Obat Formularium Rawat Jalan</h2>
             <span class="text-xs text-slate-500 code-data">
                 @if($medicines->total() > 0)
                     Menampilkan {{ $medicines->firstItem() }}–{{ $medicines->lastItem() }} dari {{ $medicines->total() }} item
                 @else
                     0 item
                 @endif
             </span>
         </div>

         <div class="overflow-x-auto">
             <table class="w-full text-left border-collapse">
                 <thead>
                     <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                         <th class="py-2.5 px-4">Kode</th>
                         <th class="py-2.5 px-3">Nama Obat & Golongan</th>
                         <th class="py-2.5 px-3">Satuan</th>
                         <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                         <th class="py-2.5 px-3 text-right">Stok</th>
                         <th class="py-2.5 px-4 text-right">Aksi</th>
                     </tr>
                 </thead>
                 <tbody class="divide-y divide-slate-100 text-xs">
                     @foreach($medicines as $med)
                         <tr class="hover:bg-slate-50/70">
                             <td class="py-2.5 px-4 font-semibold code-data text-slate-800">{{ $med->code }}</td>
                             <td class="py-2.5 px-3">
                                 <div class="font-medium text-slate-900">{{ $med->name }}</div>
                                 <div class="text-[11px] text-slate-500">{{ $med->category }}</div>
                             </td>
                             <td class="py-2.5 px-3 text-slate-600">{{ $med->unit }}</td>
                             <td class="py-2.5 px-3 text-right code-data font-medium">Rp {{ number_format((float) $med->price, 0, ',', '.') }}</td>
                             <td class="py-2.5 px-3 text-right code-data font-semibold {{ $med->stock <= 20 ? 'text-rose-700' : 'text-slate-900' }}">
                                 {{ $med->stock }}
                             </td>
                             <td class="py-2.5 px-4 text-right">
                                 <a href="{{ route('master.medicines.index', array_merge(request()->query(), ['edit' => $med->id])) }}" class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium">
                                     Ubah
                                 </a>
                             </td>
                         </tr>
                     @endforeach
                 </tbody>
             </table>
         </div>

         {{-- Navigasi Pagination < 1-30 | 31-60 > --}}
         <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 text-xs">
             <div class="text-slate-600 code-data">
                 Halaman <span class="font-semibold text-slate-900">{{ $medicines->currentPage() }}</span> dari <span class="font-semibold text-slate-900">{{ $medicines->lastPage() }}</span>
                 ({{ $medicines->firstItem() ?? 0 }}–{{ $medicines->lastItem() ?? 0 }})
             </div>

                <div class="inline-flex items-center gap-1 code-data">
                    {{-- Tombol Panah Kiri (<) --}}
                    @if ($medicines->onFirstPage())
                        <span class="px-2.5 py-1 rounded border border-slate-200 text-slate-300 cursor-not-allowed">&lt;</span>
                    @else
                        <a href="{{ $medicines->previousPageUrl() }}" class="px-2.5 py-1 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 font-semibold">&lt;</a>
                    @endif

                    @php
                        $current = $medicines->currentPage();
                        $last = $medicines->lastPage();
                        $pagesToShow = collect([1, $current - 1, $current, $current + 1, $last])
                            ->filter(fn ($p) => $p >= 1 && $p <= $last)
                            ->unique()
                            ->sort()
                            ->values();
                        $prevPage = null;
                    @endphp

                    @foreach ($pagesToShow as $page)
                        @if ($prevPage !== null && $page - $prevPage > 1)
                            <span class="px-1.5 py-1 text-slate-400">...</span>
                        @endif

                        @php
                            $start = ($page - 1) * $medicines->perPage() + 1;
                            $end = min($page * $medicines->perPage(), $medicines->total());
                        @endphp

                        @if ($page == $current)
                            <span class="px-2.5 py-1 rounded bg-teal-700 text-white font-semibold">{{ $start }}–{{ $end }}</span>
                        @else
                            <a href="{{ $medicines->url($page) }}" class="px-2.5 py-1 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100">{{ $start }}–{{ $end }}</a>
                        @endif

                        @php $prevPage = $page; @endphp
                    @endforeach

                    {{-- Tombol Panah Kanan (>) --}}
                    @if ($medicines->hasMorePages())
                        <a href="{{ $medicines->nextPageUrl() }}" class="px-2.5 py-1 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 font-semibold">&gt;</a>
                    @else
                        <span class="px-2.5 py-1 rounded border border-slate-200 text-slate-300 cursor-not-allowed">&gt;</span>
                    @endif
                </div>
         </div>
     </div>
@endsection
