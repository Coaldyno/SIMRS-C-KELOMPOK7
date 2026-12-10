<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMRS Rawat Jalan') — RSUD Sehat Sentosa</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=simrs7">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=simrs7">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=simrs7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['css/app.css', 'js/app.js'])
</head>
<body class="h-full bg-[#F4F6F9] text-slate-800">
    @php
        $user = auth()->user();
        $navClass = fn (bool $active) => $active
            ? 'flex items-center justify-between px-3 py-2 text-[13px] font-semibold rounded-md bg-[#EBF5FA] text-[#0B6B8A]'
            : 'flex items-center justify-between px-3 py-2 text-[13px] font-medium rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors';
    @endphp

    <div class="min-h-full flex flex-col">
        {{-- Top Navbar Bersih --}}
        <header class="no-print h-16 bg-white border-b border-slate-200 px-4 lg:px-6 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}?v=simrs7" alt="Logo RSUD Sehat Sentosa" class="h-9 w-auto object-contain">
                    <div class="leading-tight">
                        <div class="text-[15px] font-bold text-slate-900 tracking-tight">RSUD Sehat Sentosa</div>
                        <div class="text-[11px] font-medium text-slate-500">Sistem Informasi Rawat Jalan</div>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:flex items-center gap-2 text-xs text-slate-500 bg-slate-50 border border-slate-200/80 px-3 py-1.5 rounded-md tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-[#13A870]"></span>
                    <span>{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>

                @if($user)
                    <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-[#EBF5FA] text-[#0B6B8A] font-bold text-xs flex items-center justify-center border border-[#CBE4EE]">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <div class="text-xs font-semibold text-slate-800">{{ $user->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $user->roleLabel() }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="ml-1">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-rose-700 hover:border-rose-200 transition-colors cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </header>

        <div class="flex-1 flex min-h-0">
            {{-- Sidebar Navigasi Terang --}}
            <aside class="no-print w-60 shrink-0 bg-white border-r border-slate-200 flex flex-col justify-between">
                <nav class="p-3.5 space-y-5 overflow-y-auto">
                    <div>
                        <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Menu Utama</div>
                        <div class="space-y-0.5">
                            <a href="{{ route('dashboard') }}" class="{{ $navClass(request()->routeIs('dashboard')) }}">
                                <span>Ringkasan Harian</span>
                            </a>
                            @if(\Illuminate\Support\Facades\Route::has('apm.index'))
                                <a href="{{ route('apm.index') }}" target="_blank" class="flex items-center justify-between px-3 py-2 text-[13px] font-medium rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors">
                                    <span>Anjungan Mandiri</span>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Kiosk</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($user && $user->hasRole('loket'))
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Pendaftaran & Loket</div>
                            <div class="space-y-0.5">
                                @if(\Illuminate\Support\Facades\Route::has('registrations.index'))
                                    <a href="{{ route('registrations.index') }}" class="{{ $navClass(request()->routeIs('registrations.*')) }}">
                                        <span>Antrean & Registrasi</span>
                                    </a>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('patients.index'))
                                    <a href="{{ route('patients.index') }}" class="{{ $navClass(request()->routeIs('patients.*')) }}">
                                        <span>Data Rekam Medis</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($user && $user->hasRole('perawat', 'dokter'))
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Pelayanan Poliklinik</div>
                            <div class="space-y-0.5">
                                @if(\Illuminate\Support\Facades\Route::has('emr.index'))
                                    <a href="{{ route('emr.index') }}" class="{{ $navClass(request()->routeIs('emr.index') || request()->routeIs('emr.examine') || request()->routeIs('emr.resume') || request()->routeIs('emr.letter')) }}">
                                        <span>Pemeriksaan Medis (EMR)</span>
                                    </a>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('emr.icd10'))
                                    <a href="{{ route('emr.icd10') }}" class="{{ $navClass(request()->routeIs('emr.icd10')) }}">
                                        <span>Referensi ICD-10</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($user && $user->hasRole('farmasi'))
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Instalasi Farmasi</div>
                            <div class="space-y-0.5">
                                @if(\Illuminate\Support\Facades\Route::has('pharmacy.index'))
                                    <a href="{{ route('pharmacy.index') }}" class="{{ $navClass(request()->routeIs('pharmacy.index') || request()->routeIs('pharmacy.show')) }}">
                                        <span>Pelayanan E-Resep</span>
                                    </a>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('pharmacy.stock'))
                                    <a href="{{ route('pharmacy.stock') }}" class="{{ $navClass(request()->routeIs('pharmacy.stock')) }}">
                                        <span>Monitoring Stok Obat</span>
                                    </a>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('pharmacy.history'))
                                    <a href="{{ route('pharmacy.history') }}" class="{{ $navClass(request()->routeIs('pharmacy.history')) }}">
                                        <span>Riwayat Pengeluaran</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($user && $user->hasRole('kasir'))
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Administrasi & Kasir</div>
                            <div class="space-y-0.5">
                                @if(\Illuminate\Support\Facades\Route::has('billing.index'))
                                    <a href="{{ route('billing.index') }}" class="{{ $navClass(request()->routeIs('billing.index') || request()->routeIs('billing.show')) }}">
                                        <span>Tagihan & Klaim JKN</span>
                                    </a>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has('billing.reports'))
                                    <a href="{{ route('billing.reports') }}" class="{{ $navClass(request()->routeIs('billing.reports')) }}">
                                        <span>Laporan Kunjungan</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($user && $user->hasRole('admin'))
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-semibold text-slate-400">Pengaturan Master</div>
                            <div class="space-y-0.5">
                                @if(\Illuminate\Support\Facades\Route::has('master.polyclinics.index'))
                                    <a href="{{ route('master.employee-accounts.index') }}" class="{{ $navClass(request()->routeIs('master.employee-accounts.*')) }}">
                                        <span>Akun Pegawai</span>
                                    </a>
                                    <a href="{{ route('master.polyclinics.index') }}" class="{{ $navClass(request()->routeIs('master.polyclinics.*')) }}">
                                        <span>Unit Poliklinik</span>
                                    </a>
                                    <a href="{{ route('master.doctors.index') }}" class="{{ $navClass(request()->routeIs('master.doctors.*')) }}">
                                        <span>Dokter Pemeriksa</span>
                                    </a>
                                    <a href="{{ route('master.medicines.index') }}" class="{{ $navClass(request()->routeIs('master.medicines.*')) }}">
                                        <span>Formularium Obat</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </nav>

                <div class="p-4 border-t border-slate-100 text-[11px] text-slate-400">
                    Instalasi Rawat Jalan · Kelompok 7
                </div>
            </aside>

            {{-- Konten Halaman --}}
            <main class="flex-1 min-w-0 p-6 lg:p-7 print-surface">
                <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 tracking-tight">@yield('page_title', 'Instalasi Rawat Jalan')</h1>
                        @hasSection('page_subtitle')
                            <p class="text-[13px] text-slate-500 mt-0.5">@yield('page_subtitle')</p>
                        @endif
                    </div>
                    @hasSection('header_actions')
                        <div class="flex items-center gap-2 shrink-0">
                            @yield('header_actions')
                        </div>
                    @endif
                </div>

                @if(session('success'))
                    <div class="no-print mb-5 px-4 py-3 rounded-lg border border-emerald-200 bg-emerald-50/90 text-emerald-900 text-[13px] font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="no-print mb-5 px-4 py-3 rounded-lg border border-rose-200 bg-rose-50/90 text-rose-900 text-[13px] font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="no-print mb-5 px-4 py-3 rounded-lg border border-rose-200 bg-rose-50/90 text-rose-900 text-[13px]">
                        <div class="font-semibold mb-1">Mohon periksa kembali isian berikut:</div>
                        <ul class="list-disc list-inside text-xs space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
