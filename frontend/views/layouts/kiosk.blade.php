<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Anjungan Pendaftaran Mandiri (APM)') — RSUD Sehat Sentosa</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=simrs7">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=simrs7">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=simrs7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['css/app.css', 'js/app.js'])
</head>
<body class="min-h-full bg-[#F4F6F9] text-slate-800 flex flex-col">
    <div class="no-print h-1 w-full bg-[#0B6B8A]"></div>
    <header class="no-print bg-white border-b border-slate-200 px-6 py-3.5">
        <div class="max-w-5xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}?v=simrs7" alt="Logo RSUD Sehat Sentosa" class="h-10 w-auto object-contain">
                <div>
                    <div class="text-base font-bold text-slate-900 tracking-tight">RSUD Sehat Sentosa</div>
                    <div class="text-xs font-medium text-[#0B6B8A]">Anjungan Pendaftaran Mandiri (APM) Rawat Jalan</div>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-semibold text-slate-700 tabular-nums">{{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
                    <div class="text-[11px] text-slate-500">Check-In Mandiri Pasien Lama</div>
                </div>
                <a href="{{ route('login') }}" class="px-3 py-1.5 text-xs font-medium rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50">
                    Portal Petugas
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-6 py-8 print-surface">
        @if(session('error'))
            <div class="no-print mb-6 px-4 py-3.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-900 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="no-print mb-6 px-4 py-3.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-900 text-sm">
                <div class="font-semibold mb-1">Data belum lengkap:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="no-print border-t border-slate-200 bg-white py-3.5 px-6 text-center text-xs text-slate-500">
        Bagi Pasien Baru yang belum memiliki Nomor Rekam Medis (No. RM), silakan menuju <strong>Loket Pendaftaran Lt. 1 IRJ</strong> dengan membawa KTP/KK.
    </footer>
    @stack('scripts')
</body>
</html>
