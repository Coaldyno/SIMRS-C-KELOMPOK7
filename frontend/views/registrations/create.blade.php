@extends('layouts.app')

@section('title', 'Registrasi Kunjungan Poliklinik')
@section('page_title', 'Registrasi Kunjungan Poliklinik & Penerbitan Antrean')
@section('page_subtitle', 'Pilih pasien terdaftar, tentukan Poliklinik & Dokter pemeriksa, serta validasi penjamin Umum / SEP BPJS')

@section('header_actions')
    <a href="{{ route('registrations.index') }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
        &larr; Daftar Antrean Hari Ini
    </a>
@endsection

@section('content')
    @if(! $selectedPatient)
        {{-- Tahap Pemilihan Pasien Lama / Arahkan ke Pasien Baru --}}
        <div class="max-w-4xl bg-white border border-slate-200 rounded p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Langkah 1 — Pilih Pasien Berdasarkan Nomor RM / NIK / BPJS</h2>
                    <p class="text-xs text-slate-500">Jika pasien belum pernah berobat dan belum memiliki No. RM, klik tombol Pasien Baru.</p>
                </div>
                <a href="{{ route('patients.create') }}" class="px-3.5 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
                    + Entri Pasien Baru (Belum Punya RM)
                </a>
            </div>

            <form method="GET" action="{{ route('registrations.create') }}" class="flex gap-2 mb-5">
                <input
                    type="text"
                    name="patient_q"
                    value="{{ $patientSearch }}"
                    autofocus
                    placeholder="Ketik No. RM, NIK KTP, No. Kartu BPJS, atau Nama Pasien..."
                    class="flex-1 px-3.5 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                >
                <button type="submit" class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Cari Data RM
                </button>
            </form>

            <div class="border border-slate-200 rounded overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50">
                            <th class="py-2 px-4">No. RM</th>
                            <th class="py-2 px-3">Nama Pasien</th>
                            <th class="py-2 px-3">NIK / No. BPJS</th>
                            <th class="py-2 px-3">Tgl. Lahir</th>
                            <th class="py-2 px-4 text-right">Pilih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($searchResults as $p)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-bold code-data text-slate-900">{{ $p->rm_number }}</td>
                                <td class="py-2.5 px-3 font-medium text-slate-900">{{ $p->name }} ({{ $p->gender }})</td>
                                <td class="py-2.5 px-3 code-data text-slate-600">
                                    {{ $p->nik }}
                                    @if($p->bpjs_number)
                                        <span class="text-teal-700"> · JKN: {{ $p->bpjs_number }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 code-data">{{ $p->birth_date->format('d/m/Y') }}</td>
                                <td class="py-2.5 px-4 text-right">
                                    <a href="{{ route('registrations.create', ['patient_id' => $p->id]) }}" class="inline-block px-3 py-1 rounded bg-teal-700 hover:bg-teal-800 text-white font-semibold">
                                        Pilih Pasien
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-500">Data pasien tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- Tahap Registrasi Kunjungan Poliklinik --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 bg-white border border-slate-200 rounded p-5">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-teal-700">Identitas Pasien</span>
                    <a href="{{ route('registrations.create') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">Ganti Pasien</a>
                </div>
                <div class="text-base font-bold text-slate-900">{{ $selectedPatient->name }}</div>
                <div class="mt-1 inline-block px-2 py-0.5 rounded bg-[#EBF5FA] border border-[#CBE4EE] text-[#0B6B8A] text-xs font-semibold code-data">{{ $selectedPatient->rm_number }}</div>

                <dl class="mt-4 pt-3 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">NIK KTP</dt>
                        <dd class="code-data font-medium">{{ $selectedPatient->nik }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Jenis Kelamin / Usia</dt>
                        <dd class="font-medium">{{ $selectedPatient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $selectedPatient->ageLabel() }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">No. Kartu BPJS</dt>
                        <dd class="code-data font-medium text-teal-800">{{ $selectedPatient->bpjs_number ?: 'Tidak ada' }}</dd>
                    </div>
                    <div class="pt-1">
                        <dt class="text-slate-500 mb-0.5">Alamat</dt>
                        <dd class="text-slate-700">{{ $selectedPatient->address }}</dd>
                    </div>
                    @if($selectedPatient->allergies)
                        <div class="p-2.5 rounded bg-rose-50 border border-rose-200 text-rose-900">
                            <div class="font-bold text-[11px] uppercase">Peringatan Alergi Obat</div>
                            <div class="mt-0.5">{{ $selectedPatient->allergies }}</div>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="lg:col-span-8 bg-white border border-slate-200 rounded p-6">
                <h2 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3 mb-5">
                    Formulir Tujuan Poliklinik, Dokter Pemeriksa & Validasi Penjamin
                </h2>

                <form method="POST" action="{{ route('registrations.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="patient_id" value="{{ $selectedPatient->id }}">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Poliklinik Tujuan <span class="text-rose-600">*</span></label>
                            <select
                                name="polyclinic_id"
                                id="reg_polyclinic"
                                required
                                onchange="syncLoketDoctors()"
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700"
                            >
                                <option value="">-- Pilih Unit Poliklinik --</option>
                                @foreach($polyclinics as $poli)
                                    <option
                                        value="{{ $poli->id }}"
                                        data-fee="{{ (int) $poli->registration_fee }}"
                                        @selected((int) old('polyclinic_id') === $poli->id)
                                    >
                                        {{ $poli->name }} — Karcis Rp {{ number_format((float) $poli->registration_fee, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dokter Pemeriksa <span class="text-rose-600">*</span></label>
                            <select
                                name="doctor_id"
                                id="reg_doctor"
                                required
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700"
                            >
                                <option value="">-- Pilih Dokter --</option>
                                @foreach($polyclinics as $poli)
                                    @foreach($poli->doctors as $doc)
                                        <option
                                            value="{{ $doc->id }}"
                                            data-poli="{{ $poli->id }}"
                                            @selected((int) old('doctor_id') === $doc->id)
                                        >
                                            {{ $doc->name }} ({{ $doc->specialization }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @php
                        $selectedPayment = old('payment_type', $selectedPatient->bpjs_number ? 'bpjs' : 'umum');
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Penjamin Kunjungan <span class="text-rose-600">*</span></label>
                            <select
                                name="payment_type"
                                id="reg_payment_type"
                                onchange="syncLoketPayment()"
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700"
                            >
                                <option value="umum" @selected($selectedPayment === 'umum')>Umum / Biakes Maskin / MoU</option>
                                <option value="bpjs" @selected($selectedPayment === 'bpjs')>BPJS Kesehatan / JKN</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Skema Penjamin</label>
                            <input
                                type="text"
                                name="guarantor_notes"
                                value="{{ old('guarantor_notes') }}"
                                placeholder="Contoh: Pasien Umum Mandiri / BPJS PBI / MoU"
                                class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                            >
                        </div>
                    </div>

                    {{-- Panel Validasi Rujukan & SEP BPJS --}}
                    <div id="loket_bpjs_box" class="p-4 rounded border border-teal-300 bg-teal-50/50 space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-teal-900">Validasi Berkas Rujukan & Penerbitan SEP BPJS / JKN</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Rujukan Faskes 1/2 atau Surat Kontrol <span class="text-rose-600">*</span></label>
                                <input
                                    type="text"
                                    name="referral_number"
                                    value="{{ old('referral_number') }}"
                                    placeholder="Contoh: 130104011226P000311"
                                    class="w-full px-3 py-2 text-xs code-data bg-white border border-slate-300 rounded"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SEP (Kosongkan untuk terbit otomatis)</label>
                                <input
                                    type="text"
                                    name="sep_number"
                                    value="{{ old('sep_number') }}"
                                    placeholder="Auto: {{ $nextSepPreview }}"
                                    class="w-full px-3 py-2 text-xs code-data bg-white border border-slate-300 rounded"
                                >
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-800 cursor-pointer">
                            <input type="checkbox" name="fingerprint_verified" value="1" @checked(old('fingerprint_verified', true)) class="rounded border-slate-400 text-teal-700">
                            <span>Berkas KTP/JKN sesuai & Rekam Sidik Jari (Fingerprint) peserta telah tervalidasi</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Awal / Catatan Pengantar Loket</label>
                        <input
                            type="text"
                            name="complaint_initial"
                            value="{{ old('complaint_initial') }}"
                            placeholder="Contoh: Keluhan demam 2 hari / kontrol pasca rawat"
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                        >
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex justify-end gap-2">
                        <a href="{{ route('registrations.index') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                            Simpan Registrasi & Terbitkan Antrean Poli
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function syncLoketDoctors() {
        const poliSelect = document.getElementById('reg_polyclinic');
        const docSelect = document.getElementById('reg_doctor');
        if (!poliSelect || !docSelect) return;

        const poliId = poliSelect.value;
        let firstAvailable = '';

        Array.from(docSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const match = opt.dataset.poli === poliId;
            opt.hidden = !match;
            if (match && !firstAvailable) {
                firstAvailable = opt.value;
            }
        });

        const current = docSelect.options[docSelect.selectedIndex];
        if (!current || current.hidden || !current.value) {
            docSelect.value = firstAvailable;
        }
    }

    function syncLoketPayment() {
        const paySelect = document.getElementById('reg_payment_type');
        const bpjsBox = document.getElementById('loket_bpjs_box');
        if (!paySelect || !bpjsBox) return;
        bpjsBox.style.display = paySelect.value === 'bpjs' ? 'block' : 'none';
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncLoketDoctors();
        syncLoketPayment();
    });
</script>
@endpush
