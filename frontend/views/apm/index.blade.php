@extends('layouts.kiosk')

@section('title', 'Check-In Anjungan Mandiri (APM)')

@section('content')
    {{-- Indikator Tahapan Kiosk --}}
    <div class="grid grid-cols-3 gap-3 mb-7">
        <div class="px-4 py-3 rounded-lg border {{ ! $patient ? 'bg-[#0B6B8A] text-white border-[#0B6B8A]' : 'bg-emerald-50 text-emerald-900 border-emerald-200' }}">
            <div class="text-[11px] font-medium opacity-80">Langkah 1</div>
            <div class="text-sm font-semibold mt-0.5">Identifikasi Pasien Lama</div>
        </div>
        <div class="px-4 py-3 rounded-lg border {{ $patient ? 'bg-[#0B6B8A] text-white border-[#0B6B8A]' : 'bg-white text-slate-400 border-slate-200' }}">
            <div class="text-[11px] font-medium opacity-80">Langkah 2</div>
            <div class="text-sm font-semibold mt-0.5">Pilih Poliklinik & Penjamin</div>
        </div>
        <div class="px-4 py-3 rounded-lg border bg-white text-slate-400 border-slate-200">
            <div class="text-[11px] font-medium opacity-80">Langkah 3</div>
            <div class="text-sm font-semibold mt-0.5">Cetak Nomor Antrean</div>
        </div>
    </div>

    @if(! $patient)
        <div class="bg-white border border-slate-200/90 rounded-xl p-8 max-w-2xl mx-auto shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
            <div class="text-xs font-semibold text-[#0B6B8A]">Layanan Mandiri Pasien Terdaftar</div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Masukkan Nomor Identitas Pasien</h1>
            <p class="text-sm text-slate-500 mt-1">
                Gunakan <strong>Nomor Rekam Medis (No. RM)</strong>, <strong>NIK KTP (16 digit)</strong>, atau <strong>Nomor Kartu BPJS/JKN</strong>.
            </p>

            <form method="POST" action="{{ route('apm.lookup') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <input
                        type="text"
                        id="apm_identifier"
                        name="identifier"
                        value="{{ old('identifier', $identifier) }}"
                        required
                        autofocus
                        placeholder="Contoh: RM-2026-0001 atau 3578011405800001"
                        class="w-full px-4 py-3.5 text-base code-data font-semibold border border-slate-300 rounded-lg focus:outline-none focus:border-[#0B6B8A] focus:ring-2 focus:ring-[#0B6B8A]/15"
                    >
                </div>
                <button type="submit" class="w-full py-3.5 px-6 rounded-lg bg-[#0B6B8A] hover:bg-[#095670] text-white text-sm font-semibold transition-colors cursor-pointer">
                    Cari Data Rekam Medis
                </button>
            </form>

            @if($samplePatients->isNotEmpty())
                <div class="mt-7 pt-5 border-t border-slate-100">
                    <div class="text-xs font-medium text-slate-500 mb-2.5">Contoh data pasien terdaftar untuk simulasi:</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($samplePatients as $sp)
                            <button
                                type="button"
                                onclick="document.getElementById('apm_identifier').value = '{{ $sp->rm_number }}'"
                                class="text-left px-3 py-2.5 rounded-lg border border-slate-200 hover:border-[#0B6B8A] hover:bg-[#EBF5FA]/40 transition-colors cursor-pointer"
                            >
                                <div class="text-xs font-semibold text-slate-900">{{ $sp->name }}</div>
                                <div class="text-[11px] text-slate-500 code-data">
                                    {{ $sp->rm_number }} {{ $sp->bpjs_number ? '· BPJS: '.$sp->bpjs_number : '· Umum' }}
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 bg-white border border-slate-200/90 rounded-xl p-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
                    <span class="text-xs font-semibold text-[#13A870]">Pasien Terverifikasi</span>
                    <a href="{{ route('apm.index') }}" class="text-xs font-medium text-slate-500 hover:text-rose-700">Ganti Pasien</a>
                </div>
                <div class="text-base font-bold text-slate-900">{{ $patient->name }}</div>
                <div class="mt-1 inline-block px-2 py-0.5 rounded bg-[#EBF5FA] text-[#0B6B8A] border border-[#CBE4EE] text-xs font-semibold code-data">{{ $patient->rm_number }}</div>

                <dl class="mt-4 space-y-2 text-xs border-t border-slate-100 pt-3">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">NIK KTP</dt>
                        <dd class="font-medium code-data text-slate-800">{{ $patient->nik }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Tgl. Lahir / Usia</dt>
                        <dd class="font-medium text-slate-800">{{ $patient->birth_date->format('d/m/Y') }} ({{ $patient->ageLabel() }})</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">No. Kartu JKN</dt>
                        <dd class="font-medium code-data text-slate-800">{{ $patient->bpjs_number ?: 'Belum tercatat' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-8 bg-white border border-slate-200/90 rounded-xl p-6">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3 mb-5">
                    Pilih Poliklinik Tujuan & Jenis Penjamin
                </h2>

                <form method="POST" action="{{ route('apm.checkin') }}" class="space-y-5" id="apmForm">
                    @csrf
                    <input type="hidden" name="patient_id" value="{{ $patient->id }}">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">1. Poliklinik Tujuan</label>
                            <select
                                name="polyclinic_id"
                                id="polyclinic_select"
                                required
                                onchange="filterDoctors()"
                                class="w-full px-3.5 py-2.5 text-sm font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#0B6B8A]"
                            >
                                <option value="">-- Pilih Poliklinik --</option>
                                @foreach($polyclinics as $poli)
                                    <option value="{{ $poli->id }}" @selected((int) old('polyclinic_id') === $poli->id)>
                                        {{ $poli->name }} ({{ $poli->room_location }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">2. Dokter Pemeriksa</label>
                            <select
                                name="doctor_id"
                                id="doctor_select"
                                required
                                class="w-full px-3.5 py-2.5 text-sm font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-[#0B6B8A]"
                            >
                                <option value="">-- Pilih Poliklinik Terlebih Dahulu --</option>
                                @foreach($polyclinics as $poli)
                                    @foreach($poli->doctors as $doc)
                                        <option
                                            value="{{ $doc->id }}"
                                            data-poli="{{ $poli->id }}"
                                            @selected((int) old('doctor_id') === $doc->id)
                                        >
                                            {{ $doc->name }} — {{ $doc->schedule_notes }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">3. Jenis Penjamin Biaya</label>
                        @php
                            $defaultPayment = old('payment_type', $patient->bpjs_number ? 'bpjs' : 'umum');
                        @endphp
                        <div class="grid grid-cols-2 gap-3">
                            <label class="border rounded-lg p-3.5 cursor-pointer flex items-start gap-3 has-[:checked]:border-[#0B6B8A] has-[:checked]:bg-[#EBF5FA]/40 border-slate-200">
                                <input type="radio" name="payment_type" value="umum" @checked($defaultPayment === 'umum') onchange="toggleBpjsPanel()" class="mt-1 text-[#0B6B8A]">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">Pasien Umum / Mandiri</div>
                                    <div class="text-xs text-slate-500">Pembayaran langsung di Kasir Rawat Jalan</div>
                                </div>
                            </label>
                            <label class="border rounded-lg p-3.5 cursor-pointer flex items-start gap-3 has-[:checked]:border-[#0B6B8A] has-[:checked]:bg-[#EBF5FA]/40 border-slate-200">
                                <input type="radio" name="payment_type" value="bpjs" @checked($defaultPayment === 'bpjs') onchange="toggleBpjsPanel()" class="mt-1 text-[#0B6B8A]">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">BPJS Kesehatan / JKN</div>
                                    <div class="text-xs text-slate-500">Penerbitan SEP otomatis & verifikasi rujukan</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div id="bpjs_panel" class="p-4 rounded-lg border border-[#CBE4EE] bg-[#EBF5FA]/40 space-y-3">
                        <div class="text-xs font-semibold text-[#0B6B8A]">Verifikasi Peserta BPJS / JKN</div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Rujukan FKTP / Nomor Surat Kontrol (SKDP)</label>
                            <input
                                type="text"
                                name="referral_number"
                                value="{{ old('referral_number', '130104011226P000901') }}"
                                placeholder="Masukkan No. Rujukan Faskes 1 atau Surat Kontrol"
                                class="w-full px-3 py-2 text-sm code-data bg-white border border-slate-300 rounded-md focus:outline-none focus:border-[#0B6B8A]"
                            >
                        </div>
                        <label class="flex items-center gap-2.5 text-xs font-medium text-slate-700 pt-1 cursor-pointer">
                            <input type="checkbox" name="fingerprint_verified" value="1" @checked(old('fingerprint_verified', true)) class="w-4 h-4 rounded border-slate-300 text-[#0B6B8A]">
                            <span>Konfirmasi pemindaian Rekam Sidik Jari (Fingerprint VClaim) berhasil</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Singkat Kunjungan Hari Ini (Opsional)</label>
                        <input
                            type="text"
                            name="complaint_initial"
                            value="{{ old('complaint_initial') }}"
                            placeholder="Contoh: Kontrol obat rutin / sakit kepala"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-[#0B6B8A]"
                        >
                    </div>

                    <div class="pt-2 flex items-center gap-3">
                        <a href="{{ route('apm.index') }}" class="px-5 py-3 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                            Kembali
                        </a>
                        <button type="submit" class="flex-1 py-3 px-6 rounded-lg bg-[#0B6B8A] hover:bg-[#095670] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Check-In & Cetak Nomor Antrean
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function filterDoctors() {
        const poliSelect = document.getElementById('polyclinic_select');
        const docSelect = document.getElementById('doctor_select');
        if (!poliSelect || !docSelect) return;

        const selectedPoli = poliSelect.value;
        let firstVisible = '';

        Array.from(docSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const match = opt.dataset.poli === selectedPoli;
            opt.hidden = !match;
            if (match && !firstVisible) {
                firstVisible = opt.value;
            }
        });

        const currentOption = docSelect.options[docSelect.selectedIndex];
        if (!currentOption || currentOption.hidden || !currentOption.value) {
            docSelect.value = firstVisible;
        }
    }

    function toggleBpjsPanel() {
        const bpjsPanel = document.getElementById('bpjs_panel');
        const checked = document.querySelector('input[name="payment_type"]:checked');
        if (!bpjsPanel || !checked) return;
        bpjsPanel.style.display = checked.value === 'bpjs' ? 'block' : 'none';
    }

    document.addEventListener('DOMContentLoaded', () => {
        filterDoctors();
        toggleBpjsPanel();
    });
</script>
@endpush
