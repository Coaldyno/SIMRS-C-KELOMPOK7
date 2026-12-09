@extends('layouts.app')

@section('title', 'Pendaftaran Pasien Baru')
@section('page_title', 'Entri Data Sosial Pasien Baru & Penerbitan No. RM')
@section('page_subtitle', 'Loket Pendaftaran Lt. 1 IRJ — Verifikasi KTP/KK dan penerbitan Nomor Rekam Medis otomatis')

@section('header_actions')
    <a href="{{ route('patients.index') }}" class="px-3 py-1.5 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
        &larr; Kembali ke Daftar Pasien
    </a>
@endsection

@section('content')
    <div class="max-w-4xl bg-white border border-slate-200 rounded p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Formulir Identitas Sesuai KTP / Kartu Keluarga</h2>
                <p class="text-xs text-slate-500">Nomor Rekam Medis diterbitkan otomatis secara sekuensial saat formulir disimpan.</p>
            </div>
            <div class="px-3.5 py-2 rounded-lg bg-[#EBF5FA] border border-[#CBE4EE] text-right shrink-0">
                <div class="text-[11px] font-medium text-slate-500">Estimasi No. RM Baru</div>
                <div class="text-sm font-bold code-data text-[#0B6B8A]">{{ $nextRmPreview }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('patients.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIK KTP (16 Digit) <span class="text-rose-600">*</span></label>
                    <input
                        type="text"
                        name="nik"
                        value="{{ old('nik') }}"
                        maxlength="16"
                        required
                        placeholder="3578xxxxxxxxxxxx"
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Kartu Keluarga (Opsional)</label>
                    <input
                        type="text"
                        name="kk_number"
                        value="{{ old('kk_number') }}"
                        maxlength="16"
                        placeholder="3578xxxxxxxxxxxx"
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kartu BPJS / JKN (Bila Ada)</label>
                    <input
                        type="text"
                        name="bpjs_number"
                        value="{{ old('bpjs_number') }}"
                        maxlength="20"
                        placeholder="0001xxxxxxxxx"
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Sesuai KTP <span class="text-rose-600">*</span></label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="Nama lengkap pasien tanpa singkatan"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin <span class="text-rose-600">*</span></label>
                    <select name="gender" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700">
                        <option value="L" @selected(old('gender') === 'L')>Laki-laki (L)</option>
                        <option value="P" @selected(old('gender') === 'P')>Perempuan (P)</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan Darah</label>
                    <select name="blood_type" class="w-full px-3 py-2 text-xs border border-slate-300 rounded bg-white focus:outline-none focus:border-teal-700">
                        <option value="">-- Tidak Diketahui --</option>
                        @foreach(['A', 'B', 'AB', 'O'] as $bt)
                            <option value="{{ $bt }}" @selected(old('blood_type') === $bt)>{{ $bt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                    <input
                        type="text"
                        name="birth_place"
                        value="{{ old('birth_place') }}"
                        placeholder="Kota/Kabupaten kelahiran"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir <span class="text-rose-600">*</span></label>
                    <input
                        type="date"
                        name="birth_date"
                        value="{{ old('birth_date') }}"
                        required
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone') }}"
                        placeholder="08xxxxxxxxxx"
                        class="w-full px-3 py-2 text-xs code-data border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Domisili / KTP Lengkap <span class="text-rose-600">*</span></label>
                <textarea
                    name="address"
                    rows="2"
                    required
                    placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"
                    class="w-full px-3 py-2 text-xs border border-slate-300 rounded focus:outline-none focus:border-teal-700"
                >{{ old('address') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-rose-800 mb-1">Catatan Riwayat Alergi Obat / Makanan (Penting untuk Dokter & Farmasi)</label>
                <input
                    type="text"
                    name="allergies"
                    value="{{ old('allergies') }}"
                    placeholder="Kosongkan bila tidak ada alergi obat yang diketahui"
                    class="w-full px-3 py-2 text-xs border border-rose-200 bg-rose-50/30 rounded focus:outline-none focus:border-rose-600"
                >
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="proceed_to_registration" value="1" checked class="rounded border-slate-300 text-teal-700">
                    <span>Langsung arahkan ke formulir <strong>Registrasi Kunjungan Poliklinik</strong> setelah No. RM terbit</span>
                </label>

                <div class="flex gap-2">
                    <a href="{{ route('patients.index') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        Terbitkan No. RM & Simpan Pasien
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
