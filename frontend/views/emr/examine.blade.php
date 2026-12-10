@extends('layouts.app')

@section('title', 'EMR ' . $registration->patient->name)
@section('page_title', 'Rekam Medis Elektronik (EMR) — Pemeriksaan Poliklinik')
@section('page_subtitle', $registration->polyclinic->name . ' · Dokter: ' . $registration->doctor->name)

@section('header_actions')
    <div class="flex gap-2">
        @if($registration->medicalRecord && $registration->medicalRecord->icd10_code)
            <a href="{{ route('emr.resume', $registration) }}" target="_blank" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold">
                Cetak Resume / Surat
            </a>
        @endif
        <a href="{{ route('emr.index') }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
            &larr; Daftar Antrean Poli
        </a>
    </div>
@endsection

@section('content')
    @php
        $mr = $registration->medicalRecord;
        $canInputSoap = auth()->user()->hasRole('dokter');
        $dispensedPrescriptions = $registration->prescriptions->where('status', 'diserahkan');
        $editablePrescription = $registration->prescriptions->firstWhere('status', '!=', 'diserahkan');
        $existingItems = $editablePrescription?->items ?? collect();
    @endphp

    {{-- Banner Identitas Pasien & Peringatan Klinis --}}
    <div class="bg-white border border-slate-200 rounded p-4 mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="px-3.5 py-2 rounded-lg bg-[#EBF5FA] border border-[#CBE4EE] text-[#0B6B8A] text-center">
                <div class="text-[10px] font-medium text-slate-500">Antrean</div>
                <div class="text-lg font-bold code-data">{{ $registration->queue_code }}</div>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">{{ $registration->patient->name }}</h2>
                    <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-300 text-xs font-semibold code-data">{{ $registration->patient->rm_number }}</span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase border {{ $registration->payment_type === 'bpjs' ? 'bg-teal-50 text-teal-800 border-teal-200' : 'bg-slate-100 text-slate-700 border-slate-300' }}">
                        {{ $registration->payment_type }}
                    </span>
                </div>
                <div class="text-xs text-slate-600 mt-0.5">
                    {{ $registration->patient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} · Tgl Lahir: <span class="code-data">{{ $registration->patient->birth_date->format('d/m/Y') }}</span> ({{ $registration->patient->ageLabel() }})
                    @if($registration->complaint_initial)
                        · Keluhan Loket: <strong>{{ $registration->complaint_initial }}</strong>
                    @endif
                </div>
            </div>
        </div>

        @if($registration->patient->allergies)
            <div class="px-3.5 py-2 rounded border border-rose-300 bg-rose-50 text-rose-900 text-xs">
                <div class="font-bold uppercase text-[10px] tracking-wider">Peringatan Alergi Obat</div>
                <div class="font-semibold">{{ $registration->patient->allergies }}</div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Asesmen Awal Perawat (TTV) & Riwayat Medis --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white border border-slate-200 rounded p-5">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-sky-700">Asesmen Awal Keperawatan</div>
                        <h3 class="text-sm font-bold text-slate-900">Tanda-Tanda Vital (TTV)</h3>
                    </div>
                    @if($mr?->ttv_recorded_at)
                        <span class="text-[11px] code-data text-emerald-700 font-medium">{{ $mr->ttv_recorded_at->format('H:i') }} WIB</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('emr.ttv.save', $registration) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tekanan Darah (mmHg) <span class="text-rose-600">*</span></label>
                            <input
                                type="text"
                                name="blood_pressure"
                                value="{{ old('blood_pressure', $mr?->blood_pressure) }}"
                                required
                                placeholder="120/80"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Suhu Tubuh (°C) <span class="text-rose-600">*</span></label>
                            <input
                                type="number"
                                step="0.1"
                                name="temperature"
                                value="{{ old('temperature', $mr?->temperature) }}"
                                required
                                placeholder="36.6"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Badan (kg) <span class="text-rose-600">*</span></label>
                            <input
                                type="number"
                                step="0.1"
                                name="weight"
                                value="{{ old('weight', $mr?->weight) }}"
                                required
                                placeholder="62.5"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tinggi Badan (cm)</label>
                            <input
                                type="number"
                                step="0.1"
                                name="height"
                                value="{{ old('height', $mr?->height) }}"
                                placeholder="165"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nadi (x/menit)</label>
                            <input
                                type="number"
                                name="pulse"
                                value="{{ old('pulse', $mr?->pulse) }}"
                                placeholder="80"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Napas / RR (x/menit)</label>
                            <input
                                type="number"
                                name="respiratory_rate"
                                value="{{ old('respiratory_rate', $mr?->respiratory_rate) }}"
                                placeholder="18"
                                class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Skrining Perawat</label>
                        <textarea
                            name="nurse_notes"
                            rows="2"
                            placeholder="Risiko jatuh, skala nyeri, atau keluhan awal..."
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >{{ old('nurse_notes', $mr?->nurse_notes) }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2 px-4 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        Simpan Tanda-Tanda Vital (TTV)
                    </button>
                </form>
            </div>

            {{-- Riwayat Kunjungan Sebelumnya --}}
            <div class="bg-white border border-slate-200 rounded overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Rekam Jejak Kunjungan Terdahulu</h3>
                </div>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    @forelse($previousRecords as $prev)
                        <div class="p-3.5 text-xs space-y-1">
                            <div class="flex justify-between font-semibold text-slate-900">
                                <span class="code-data">{{ $prev->examined_at->format('d/m/Y') }}</span>
                                <span>{{ $prev->registration->polyclinic->name }}</span>
                            </div>
                            <div class="text-teal-800 font-medium">
                                <span class="code-data font-bold">[{{ $prev->icd10_code }}]</span> {{ $prev->diagnosis_name }}
                            </div>
                            <div class="text-[11px] text-slate-600">S: {{ $prev->subjective }}</div>
                            <div class="text-[11px] text-slate-600">P: {{ $prev->plan }}</div>
                        </div>
                    @empty
                        <div class="p-5 text-center text-xs text-slate-500">Belum ada riwayat pemeriksaan sebelumnya.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Pemeriksaan Dokter (SOAP, ICD-10, E-Resep & Tindak Lanjut) --}}
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-5">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-teal-700">Pemeriksaan Medis Dokter</div>
                    <h3 class="text-sm font-bold text-slate-900">Catatan Klinis SOAP, Diagnosa ICD-10 & E-Resep Obat</h3>
                </div>
                <span class="px-2.5 py-1 rounded border text-xs font-semibold uppercase {{ $registration->status === 'selesai' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-sky-50 text-sky-800 border-sky-200' }}">
                    Status: {{ $registration->status }}
                </span>
            </div>

            @if(! $canInputSoap)
                <div class="mb-4 px-4 py-3 rounded border border-amber-300 bg-amber-50 text-amber-900 text-xs">
                    Anda masuk sebagai <strong>Perawat Poliklinik</strong>. Silakan melengkapi <strong>Tanda-Tanda Vital (TTV)</strong> di panel kiri; pengisian akhir SOAP & E-Resep dilakukan oleh akun <strong>Dokter Pemeriksa</strong>.
                </div>
            @endif

            <form method="POST" action="{{ route('emr.soap.save', $registration) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="blood_pressure" value="{{ $mr?->blood_pressure }}">
                <input type="hidden" name="temperature" value="{{ $mr?->temperature }}">
                <input type="hidden" name="weight" value="{{ $mr?->weight }}">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1">S — Subjective (Keluhan & Anamnesis) <span class="text-rose-600">*</span></label>
                        <textarea
                            name="subjective"
                            rows="3"
                            required
                            @disabled(! $canInputSoap)
                            placeholder="Keluhan utama, riwayat penyakit sekarang, durasi gejala..."
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700 disabled:bg-slate-100"
                        >{{ old('subjective', $mr?->subjective ?? $registration->complaint_initial) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1">O — Objective (Pemeriksaan Fisik & Penunjang) <span class="text-rose-600">*</span></label>
                        <textarea
                            name="objective"
                            rows="3"
                            required
                            @disabled(! $canInputSoap)
                            placeholder="Keadaan umum, kesadaran, temuan fisik lokalis, hasil lab/radiologi..."
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700 disabled:bg-slate-100"
                        >{{ old('objective', $mr?->objective) }}</textarea>
                    </div>
                </div>

                {{-- Assessment ICD-10 --}}
                <div class="p-4 rounded border border-slate-200 bg-slate-50/70 space-y-3">
                    <div class="text-xs font-bold text-slate-800">A — Assessment (Kode Diagnosa Utama ICD-10) <span class="text-rose-600">*</span></div>
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-5">
                            <label for="icd10_search" class="block text-[11px] font-semibold text-slate-600 mb-1">Cari Referensi ICD-10</label>
                            <input
                                type="search"
                                id="icd10_search"
                                data-url="{{ route('emr.icd10.search') }}"
                                maxlength="100"
                                autocomplete="off"
                                @disabled(! $canInputSoap)
                                placeholder="Kode atau nama diagnosa"
                                class="w-full px-3 py-2 mb-1.5 text-xs border border-slate-300 rounded bg-white"
                            >
                            <select
                                id="icd10_picker"
                                aria-label="Pilih referensi ICD-10"
                                onchange="applyIcd10Selection()"
                                @disabled(! $canInputSoap)
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white"
                            >
                                <option value="">-- Pilih dari Daftar ICD-10 --</option>
                                @foreach($icd10Codes as $icd)
                                    <option
                                        value="{{ $icd->code }}"
                                        data-name="{{ $icd->displayName() }}"
                                        @selected(old('icd10_code', $mr?->icd10_code) === $icd->code)
                                    >
                                        {{ $icd->code }} — {{ $icd->displayName() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kode ICD-10</label>
                            <input
                                type="text"
                                id="icd10_code_input"
                                name="icd10_code"
                                value="{{ old('icd10_code', $mr?->icd10_code) }}"
                                required
                                @disabled(! $canInputSoap)
                                placeholder="J06.9"
                                class="w-full px-3 py-2 text-xs code-data uppercase font-bold border border-slate-300 rounded bg-white"
                            >
                        </div>
                        <div class="md:col-span-5">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi Diagnosa Medis</label>
                            <input
                                type="text"
                                id="diagnosis_name_input"
                                name="diagnosis_name"
                                value="{{ old('diagnosis_name', $mr?->diagnosis_name) }}"
                                @disabled(! $canInputSoap)
                                placeholder="Nama diagnosa klinis"
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white"
                            >
                        </div>
                    </div>
                    <div>
                        <input
                            type="text"
                            name="assessment_notes"
                            value="{{ old('assessment_notes', $mr?->assessment_notes) }}"
                            @disabled(! $canInputSoap)
                            placeholder="Diagnosa sekunder / diagnosa banding (opsional)"
                            class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded bg-white"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-1">P — Plan (Rencana Terapi, Tindakan & Edukasi Pasien) <span class="text-rose-600">*</span></label>
                    <textarea
                        name="plan"
                        rows="2"
                        required
                        @disabled(! $canInputSoap)
                        placeholder="Instruksi terapi medikamentosa, non-medikamentosa, diet, dan edukasi..."
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700 disabled:bg-slate-100"
                    >{{ old('plan', $mr?->plan) }}</textarea>
                </div>

                {{-- Builder E-Resep Obat (Mendukung Resep Awal & Resep Susulan Pasca Lab) --}}
                <div class="border border-slate-200 rounded overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold text-slate-800">
                                @if($dispensedPrescriptions->isNotEmpty() && ! $editablePrescription)
                                    E-Resep Susulan / Tambahan Instalasi Farmasi (Opsional)
                                @else
                                    E-Resep Instalasi Farmasi Rawat Jalan (Opsional)
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500">
                                @if($dispensedPrescriptions->isNotEmpty() && ! $editablePrescription)
                                    Resep sebelumnya sudah diserahkan Farmasi. Tambahkan obat di bawah bila dokter perlu meresepkan obat susulan (misal setelah hasil Lab/Radiologi keluar).
                                @elseif($editablePrescription)
                                    Resep <span class="code-data font-semibold text-[#0B6B8A]">{{ $editablePrescription->prescription_number }}</span> ({{ strtoupper($editablePrescription->status) }}) tersimpan di antrean Farmasi &amp; masih dapat diperbarui sebelum diserahkan.
                                @else
                                    Obat yang diisi langsung tersimpan &amp; diteruskan ke antrean Depo Farmasi (termasuk saat Order Lab/Radiologi). Kosongkan bila tidak perlu obat.
                                @endif
                            </div>
                        </div>
                        @if($canInputSoap)
                            <button type="button" onclick="addMedicineRow()" class="shrink-0 px-3 py-1 rounded-md border border-[#CBE4EE] bg-[#EBF5FA] hover:bg-[#d6ecf3] text-[#0B6B8A] text-xs font-semibold cursor-pointer">
                                + Tambah Obat
                            </button>
                        @endif
                    </div>

                    @if($dispensedPrescriptions->isNotEmpty())
                        <div class="px-4 py-3 bg-emerald-50/70 border-b border-emerald-200 text-xs text-emerald-950 space-y-2">
                            <div class="font-semibold text-emerald-900">Riwayat E-Resep Kunjungan Ini yang Sudah Diserahkan Farmasi ({{ $dispensedPrescriptions->count() }} resep):</div>
                            @foreach($dispensedPrescriptions as $doneRx)
                                <div class="bg-white/90 border border-emerald-200 rounded px-3 py-2">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="font-bold code-data text-emerald-900">{{ $doneRx->prescription_number }}</span>
                                        <span class="text-slate-500 code-data">Diserahkan {{ $doneRx->dispensed_at?->format('d/m/Y H:i') }} WIB</span>
                                    </div>
                                    <ul class="list-disc list-inside text-[11px] text-slate-700 space-y-0.5">
                                        @foreach($doneRx->items as $doneItem)
                                            <li><strong>{{ $doneItem->medicine->name }}</strong> — {{ $doneItem->quantity }} {{ $doneItem->medicine->unit }} ({{ $doneItem->dosage }}{{ $doneItem->instructions ? ', '.$doneItem->instructions : '' }})</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="p-3 space-y-2" id="prescription_rows">
                        @forelse($existingItems as $idx => $item)
                            <div class="grid grid-cols-12 gap-2 items-center prescription-row">
                                <div class="col-span-5">
                                    <select name="items[{{ $idx }}][medicine_id]" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white">
                                        <option value="">-- Pilih Obat --</option>
                                        @foreach($medicines as $med)
                                            <option value="{{ $med->id }}" @selected($item->medicine_id === $med->id)>
                                                {{ $med->name }} (Stok: {{ $med->stock }} {{ $med->unit }} · Rp {{ number_format((float) $med->price, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-2">
                                    <input type="number" name="items[{{ $idx }}][quantity]" value="{{ $item->quantity }}" min="1" placeholder="Jml" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs code-data border border-slate-300 rounded">
                                </div>
                                <div class="col-span-2">
                                    <input type="text" name="items[{{ $idx }}][dosage]" value="{{ $item->dosage }}" placeholder="3 x 1" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
                                </div>
                                <div class="col-span-2">
                                    <input type="text" name="items[{{ $idx }}][instructions]" value="{{ $item->instructions }}" placeholder="Sesudah makan" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
                                </div>
                                <div class="col-span-1 text-right">
                                    @if($canInputSoap)
                                        <button type="button" onclick="this.closest('.prescription-row').remove()" class="px-2 py-1 text-xs text-rose-700 hover:bg-rose-50 rounded cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="grid grid-cols-12 gap-2 items-center prescription-row">
                                <div class="col-span-5">
                                    <select name="items[0][medicine_id]" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white">
                                        <option value="">-- Pilih Obat (Bila Ada Resep) --</option>
                                        @foreach($medicines as $med)
                                            <option value="{{ $med->id }}">
                                                {{ $med->name }} (Stok: {{ $med->stock }} {{ $med->unit }} · Rp {{ number_format((float) $med->price, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-2">
                                    <input type="number" name="items[0][quantity]" min="1" placeholder="Jumlah" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs code-data border border-slate-300 rounded">
                                </div>
                                <div class="col-span-2">
                                    <input type="text" name="items[0][dosage]" placeholder="3 x 1 tab" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
                                </div>
                                <div class="col-span-2">
                                    <input type="text" name="items[0][instructions]" placeholder="Sesudah makan" @disabled(! $canInputSoap) class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
                                </div>
                                <div class="col-span-1 text-right">
                                    @if($canInputSoap)
                                        <button type="button" onclick="this.closest('.prescription-row').remove()" class="px-2 py-1 text-xs text-rose-700 hover:bg-rose-50 rounded cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Keputusan Tindak Lanjut Dokter sesuai Flowchart --}}
                @php
                    $selectedFollowUp = old('follow_up_type', $mr?->follow_up_type ?? 'selesai_layanan');
                @endphp
                <div class="p-4 rounded border border-slate-200 bg-slate-50/70 space-y-3">
                    <label class="block text-xs font-bold text-slate-800">Keputusan Tindak Lanjut Pelayanan Poliklinik</label>
                    <select
                        name="follow_up_type"
                        id="follow_up_select"
                        onchange="toggleFollowUpFields()"
                        @disabled(! $canInputSoap)
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white font-medium"
                    >
                        <option value="selesai_layanan" @selected($selectedFollowUp === 'selesai_layanan')>Selesai Layanan Rawat Jalan</option>
                        <option value="kontrol_ulang" @selected($selectedFollowUp === 'kontrol_ulang')>Perlu Kontrol Ulang (Terbitkan Surat Kontrol / SKDP)</option>
                        <option value="rujuk_internal" @selected($selectedFollowUp === 'rujuk_internal')>Rujuk Internal Antar Poliklinik</option>
                        <option value="penunjang_diagnostik" @selected($selectedFollowUp === 'penunjang_diagnostik')>Order Penunjang Diagnostik (Lab / Radiologi — Status Tetap Diperiksa)</option>
                    </select>

                    <div id="followup_kontrol_box" class="hidden">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Rencana Kontrol Berikutnya</label>
                        <input
                            type="date"
                            name="follow_up_date"
                            value="{{ old('follow_up_date', $mr?->follow_up_date?->format('Y-m-d')) }}"
                            class="w-full sm:w-64 px-3 py-1.5 text-xs code-data border border-slate-300 rounded bg-white"
                        >
                    </div>

                    <div id="followup_rujuk_box" class="hidden">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Poliklinik Tujuan Rujukan Internal</label>
                        <select name="referred_polyclinic_id" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded bg-white">
                            <option value="">-- Pilih Poliklinik Tujuan --</option>
                            @foreach($otherPolyclinics as $op)
                                <option value="{{ $op->id }}" @selected((int) old('referred_polyclinic_id', $mr?->referred_polyclinic_id) === $op->id)>
                                    {{ $op->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="followup_diagnostik_box" class="hidden">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Permintaan Pemeriksaan Lab / Radiologi</label>
                        <input
                            type="text"
                            name="diagnostic_notes"
                            value="{{ old('diagnostic_notes', $mr?->diagnostic_notes) }}"
                            placeholder="Contoh: Darah Lengkap, GDS, Foto Thorax PA"
                            class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded bg-white"
                        >
                    </div>
                </div>

                @if($canInputSoap)
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <a href="{{ route('emr.index') }}" class="px-4 py-2.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                            Kembali
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold tracking-wide cursor-pointer">
                            Simpan Rekam Medis SOAP & Selesaikan Pemeriksaan
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <template id="medicine_row_template">
        <div class="grid grid-cols-12 gap-2 items-center prescription-row">
            <div class="col-span-5">
                <select name="items[__INDEX__][medicine_id]" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white">
                    <option value="">-- Pilih Obat --</option>
                    @foreach($medicines as $med)
                        <option value="{{ $med->id }}">
                            {{ $med->name }} (Stok: {{ $med->stock }} {{ $med->unit }} · Rp {{ number_format((float) $med->price, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2">
                <input type="number" name="items[__INDEX__][quantity]" min="1" placeholder="Jumlah" class="w-full px-2.5 py-1.5 text-xs code-data border border-slate-300 rounded">
            </div>
            <div class="col-span-2">
                <input type="text" name="items[__INDEX__][dosage]" placeholder="3 x 1 tab" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
            </div>
            <div class="col-span-2">
                <input type="text" name="items[__INDEX__][instructions]" placeholder="Sesudah makan" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded">
            </div>
            <div class="col-span-1 text-right">
                <button type="button" onclick="this.closest('.prescription-row').remove()" class="px-2 py-1 text-xs text-rose-700 hover:bg-rose-50 rounded cursor-pointer">Hapus</button>
            </div>
        </div>
    </template>
@endsection

@push('scripts')
<script>
    let rowIndex = {{ max($existingItems->count(), 1) + 1 }};

    function addMedicineRow() {
        const container = document.getElementById('prescription_rows');
        const tpl = document.getElementById('medicine_row_template').innerHTML.replaceAll('__INDEX__', rowIndex++);
        container.insertAdjacentHTML('beforeend', tpl);
    }

    function applyIcd10Selection() {
        const picker = document.getElementById('icd10_picker');
        if (!picker || !picker.value) return;
        const selected = picker.options[picker.selectedIndex];
        document.getElementById('icd10_code_input').value = picker.value;
        document.getElementById('diagnosis_name_input').value = selected.dataset.name || '';
    }

    const icdSearch = document.getElementById('icd10_search');
    const icdPicker = document.getElementById('icd10_picker');
    if (icdSearch && !icdSearch.disabled && icdPicker) {
        const initialOptions = Array.from(icdPicker.options);
        let searchTimer;
        let searchVersion = 0;

        icdSearch.addEventListener('input', () => {
            const query = icdSearch.value.trim();
            const version = ++searchVersion;
            clearTimeout(searchTimer);

            if (!query) {
                icdPicker.replaceChildren(...initialOptions);
                icdPicker.value = document.getElementById('icd10_code_input').value;
                if (icdPicker.selectedIndex < 0) icdPicker.selectedIndex = 0;
                return;
            }

            icdPicker.replaceChildren(new Option('Mencari…', ''));
            searchTimer = setTimeout(async () => {
                const url = new URL(icdSearch.dataset.url, window.location.href);
                url.searchParams.set('q', query);

                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('ICD-10 search failed');
                    const codes = await response.json();
                    if (version !== searchVersion) return;

                    icdPicker.replaceChildren(new Option(codes.length ? 'Pilih hasil pencarian' : 'Kode tidak ditemukan', ''));
                    for (const { code, name } of codes) {
                        const option = new Option(`${code} — ${name}`, code);
                        option.dataset.name = name;
                        icdPicker.add(option);
                    }
                } catch {
                    if (version === searchVersion) {
                        icdPicker.replaceChildren(new Option('Pencarian gagal. Coba lagi.', ''));
                    }
                }
            }, 250);
        });
    }

    function toggleFollowUpFields() {
        const sel = document.getElementById('follow_up_select');
        if (!sel) return;
        document.getElementById('followup_kontrol_box').classList.toggle('hidden', sel.value !== 'kontrol_ulang');
        document.getElementById('followup_rujuk_box').classList.toggle('hidden', sel.value !== 'rujuk_internal');
        document.getElementById('followup_diagnostik_box').classList.toggle('hidden', sel.value !== 'penunjang_diagnostik');
    }

    document.addEventListener('DOMContentLoaded', toggleFollowUpFields);
</script>
@endpush
