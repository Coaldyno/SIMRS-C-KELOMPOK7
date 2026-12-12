@extends('layouts.app')

@section('title', 'Monitoring Stok & Mutasi Obat IRJ')
@section('page_title', 'Monitoring Stok Obat & Riwayat Penyerahan Farmasi')
@section('page_subtitle', 'Pemantauan ketersediaan sediaan obat Depo Farmasi Rawat Jalan dan log penyerahan resep harian')

@section('header_actions')
    <a href="{{ route('pharmacy.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
        &larr; Kembali ke Antrean E-Resep
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-5">
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Total Item Formularium</div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $stockSummary['total_items'] }} sediaan</div>
            <div class="text-[11px] text-slate-400 mt-0.5">{{ $stockSummary['active_items'] }} item aktif diresepkan</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                <span>Stok Menipis (&le; 25)</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $stockSummary['low_stock_items'] }} item</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Perlu pengajuan mutasi gudang</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <span class="w-2 h-2 rounded-full bg-[#13A870]"></span>
                <span>Resep Diserahkan Hari Ini</span>
            </div>
            <div class="text-xl font-bold code-data text-slate-900 mt-1">{{ $stockSummary['dispensed_today'] }} resep</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Tercatat potong stok otomatis</div>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-lg p-4">
            <div class="text-xs font-medium text-slate-500">Unit Pelayanan</div>
            <div class="text-base font-bold text-[#0B6B8A] mt-1.5">Depo Farmasi IRJ</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pelayanan Rawat Jalan</div>
        </div>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-lg p-4 mb-5">
        <form method="GET" action="{{ route('pharmacy.stock') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Cari Kode / Nama Obat</label>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Contoh: Paracetamol atau OBT-001"
                    class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]"
                >
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Golongan Farmakologi</label>
                <select name="category" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="">Semua Golongan</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status Ketersediaan</label>
                <select name="stock_filter" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md bg-white focus:outline-none focus:border-[#0B6B8A]">
                    <option value="all" @selected($stockFilter === 'all')>Semua Stok</option>
                    <option value="low" @selected($stockFilter === 'low')>Stok Menipis (&le; 25)</option>
                    <option value="safe" @selected($stockFilter === 'safe')>Stok Aman (&gt; 25)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Filter Stok
                </button>
                <a href="{{ route('pharmacy.stock') }}" class="py-2 px-3 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium">
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if($correctionMedicine)
        <section id="koreksi-stok" class="bg-white border border-slate-200 rounded-lg p-4 mb-5">
            <h2 class="text-sm font-semibold text-slate-900">Koreksi Stok {{ $correctionMedicine->name }}</h2>
            <p class="mt-1 text-xs text-slate-600">
                Stok tercatat {{ $correctionMedicine->stock }} {{ $correctionMedicine->unit }}.
                Masukkan jumlah hasil pemeriksaan fisik.
            </p>
            <form method="POST" action="{{ route('pharmacy.stock.correct', $correctionMedicine) }}" class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @csrf
                <input type="hidden" name="expected_stock" value="{{ $correctionMedicine->stock }}">
                <div>
                    <label for="stock_after" class="block text-xs font-medium text-slate-600 mb-1">Stok Hasil Pemeriksaan</label>
                    <input id="stock_after" name="stock_after" type="number" min="0" max="{{ \App\Models\Medicine::MAX_STOCK }}" required
                        value="{{ old('stock_after') }}" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md focus:outline-none focus:border-teal-700">
                </div>
                <div class="lg:col-span-2">
                    <label for="stock_reason" class="block text-xs font-medium text-slate-600 mb-1">Alasan Koreksi</label>
                    <input id="stock_reason" name="reason" maxlength="255" required value="{{ old('reason') }}"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-md focus:outline-none focus:border-teal-700">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="px-3 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">Simpan Koreksi</button>
                    <a href="{{ route('pharmacy.stock', request()->only(['q', 'category', 'stock_filter'])) }}" class="px-3 py-2 rounded-md border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                </div>
            </form>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 bg-white border border-slate-200/90 rounded-lg overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Ketersediaan Obat Depo IRJ</h2>
                <span class="text-xs code-data text-slate-500">{{ $medicines->count() }} item ditampilkan</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 font-semibold text-slate-500 bg-slate-50/70">
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-3">Nama Sediaan & Golongan</th>
                            <th class="py-3 px-3 text-right">Harga Satuan</th>
                            <th class="py-3 px-3 text-center">Terpakai</th>
                            <th class="py-3 px-3 text-center">Sisa Stok</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-4 text-right">Penyesuaian Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($medicines as $med)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-semibold code-data text-slate-800">{{ $med->code }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-900">{{ $med->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $med->category }} · Satuan {{ $med->unit }}</div>
                                </td>
                                <td class="py-3 px-3 text-right code-data text-slate-700">
                                    Rp {{ number_format((float) $med->price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center code-data text-slate-600">
                                    {{ (int) ($med->dispensed_qty ?? 0) }}
                                </td>
                                <td class="py-3 px-3 text-center font-bold code-data {{ $med->stock <= 25 ? 'text-rose-700' : 'text-slate-900' }}">
                                    {{ $med->stock }}
                                </td>
                                <td class="py-3 px-3">
                                    @if($med->stock <= 0)
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-rose-50 text-rose-800 border-rose-200">Habis</span>
                                    @elseif($med->stock <= 25)
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-amber-50 text-amber-800 border-amber-200">Menipis</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-medium rounded border bg-emerald-50 text-emerald-800 border-emerald-200">Aman</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <form method="POST" action="{{ route('pharmacy.stock.restock', $med) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <input
                                            type="number"
                                            name="add_stock"
                                            min="1"
                                            max="100000"
                                            placeholder="+Jml"
                                            aria-label="Jumlah stok masuk untuk {{ $med->name }}"
                                            required
                                            class="w-16 px-2 py-1 text-[11px] code-data border border-slate-300 rounded focus:outline-none focus:border-[#0B6B8A]"
                                        >
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#0B6B8A] hover:bg-[#08546d] text-white text-[11px] font-semibold cursor-pointer">
                                            + Stok
                                        </button>
                                    </form>
                                    <a href="{{ route('pharmacy.stock', request()->only(['q', 'category', 'stock_filter']) + ['correct' => $med->id]) }}#koreksi-stok"
                                        class="block mt-1 text-[11px] font-semibold text-teal-700 hover:underline">Koreksi Stok</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">Tidak ada item obat yang sesuai kriteria pencarian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <section id="riwayat-stok" class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
                <div class="px-4 py-3.5 border-b border-slate-200">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat Penyesuaian Stok</h2>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($adjustments as $adjustment)
                        <div class="p-3.5 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $adjustment->medicine->name }}</span>
                                <span class="font-semibold text-teal-700 whitespace-nowrap">
                                    {{ $adjustment->type === \App\Models\MedicineStockAdjustment::CORRECTION ? 'Koreksi' : 'Stok Masuk' }}
                                </span>
                            </div>
                            <div class="text-slate-700 code-data">{{ $adjustment->stock_before }} → {{ $adjustment->stock_after }} {{ $adjustment->medicine->unit }}</div>
                            @if($adjustment->reason)
                                <p class="text-slate-600">{{ $adjustment->reason }}</p>
                            @endif
                            <div class="text-[11px] text-slate-500">{{ $adjustment->created_at->format('d/m/Y H:i') }} WIB · {{ $adjustment->operator_name }}</div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-500">Belum ada penyesuaian stok.</div>
                    @endforelse
                </div>
                @if($adjustments->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">{{ $adjustments->links() }}</div>
                @endif
            </section>

            <section class="bg-white border border-slate-200/90 rounded-lg overflow-hidden">
                <div class="px-4 py-3.5 border-b border-slate-200">
                    <h2 class="text-sm font-semibold text-slate-900">Log Pengeluaran Obat Terbaru</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">10 item terakhir yang telah diserahkan ke pasien</p>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentDispensed as $log)
                        <div class="p-3.5 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-900">{{ $log->medicine->name }}</span>
                                <span class="font-bold code-data text-[#0B6B8A]">-{{ $log->quantity }} {{ $log->medicine->unit }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600">
                                Pasien: <strong>{{ $log->prescription->registration->patient->name }}</strong>
                                ({{ $log->prescription->prescription_number }})
                            </div>
                            <div class="text-[11px] text-slate-400 code-data">
                                {{ $log->prescription->dispensed_at?->format('d/m/Y H:i') }} WIB · {{ $log->prescription->pharmacist?->name ?? 'Apoteker IRJ' }}
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-500">Belum ada riwayat pengeluaran obat.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
