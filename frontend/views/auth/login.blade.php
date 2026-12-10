<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Petugas — SIMRS RSUD Sehat Sentosa</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=simrs7">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=simrs7">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=simrs7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['css/app.css', 'js/app.js'])
</head>
<body class="min-h-full bg-[#F4F6F9] text-slate-800 flex flex-col">
    {{-- Garis Identitas Atas --}}
    <div class="h-1 w-full bg-[#0B6B8A]"></div>

    <div class="flex-1 flex flex-col justify-center items-center px-4 py-10">
        <div class="w-full max-w-[420px]">
            {{-- Identitas Rumah Sakit --}}
            <div class="text-center mb-6">
                <img
                    src="{{ asset('images/logo.png') }}?v=simrs7"
                    alt="Logo RSUD Sehat Sentosa"
                    class="h-16 w-auto mx-auto mb-3 object-contain"
                >
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">RSUD Sehat Sentosa</h1>
                <p class="text-[13px] text-slate-500 mt-0.5">Sistem Informasi Manajemen Rumah Sakit — Rawat Jalan</p>
            </div>

            {{-- Kartu Form Masuk --}}
            <div class="bg-white border border-slate-200/90 rounded-xl shadow-[0_1px_3px_rgba(15,23,42,0.05)] p-7">
                <div class="mb-5">
                    <h2 class="text-[15px] font-semibold text-slate-900">Masuk Portal Petugas</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Gunakan akun petugas sesuai penugasan unit layanan.</p>
                </div>

                @if($errors->any())
                    <div class="mb-4 px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="login" class="block text-xs font-semibold text-slate-700 mb-1.5">Username atau Email</label>
                        <input
                            type="text"
                            id="login"
                            name="login"
                            value="{{ old('login') }}"
                            required
                            autofocus
                            placeholder="Masukkan username petugas"
                            class="w-full h-10 px-3.5 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0B6B8A] focus:ring-2 focus:ring-[#0B6B8A]/15 transition-shadow"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            placeholder="Masukkan kata sandi"
                            class="w-full h-10 px-3.5 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0B6B8A] focus:ring-2 focus:ring-[#0B6B8A]/15 transition-shadow"
                        >
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0B6B8A] focus:ring-[#0B6B8A]">
                            <span>Tetap masuk di perangkat ini</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full h-10 px-4 rounded-lg bg-[#0B6B8A] hover:bg-[#095670] text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Masuk
                    </button>
                </form>

                @if(\Illuminate\Support\Facades\Route::has('apm.index'))
                    <div class="mt-5 pt-4 border-t border-slate-100 text-center">
                        <a href="{{ route('apm.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0B6B8A] hover:text-[#095670]">
                            <span>Buka Layar Anjungan Pendaftaran Mandiri (APM)</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Panduan Akun Simulasi yang Ringkas & Tidak Mengganggu Visual --}}
            <details class="mt-4 bg-white/70 border border-slate-200/80 rounded-lg px-4 py-2.5 text-xs text-slate-600">
                <summary class="font-medium text-slate-600 cursor-pointer select-none">
                    Daftar akun simulasi per unit kerja (kata sandi: <span class="font-semibold text-slate-800">password</span>)
                </summary>
                <div class="mt-2.5 pt-2.5 border-t border-slate-200/70 grid grid-cols-2 gap-1.5">
                    @foreach($demoAccounts as $acc)
                        <button
                            type="button"
                            onclick="fillLogin('{{ $acc->username }}')"
                            class="text-left px-2.5 py-1.5 rounded border border-slate-200 bg-white hover:border-[#0B6B8A] hover:bg-[#EBF5FA]/50 transition-colors cursor-pointer"
                        >
                            <div class="font-semibold text-slate-800 truncate">{{ $acc->username }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $acc->name }}</div>
                        </button>
                    @endforeach
                </div>
            </details>
        </div>
    </div>

    <footer class="py-4 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} RSUD Sehat Sentosa · SIMRS Instalasi Rawat Jalan
    </footer>

    <script>
        function fillLogin(username) {
            document.getElementById('login').value = username;
            document.getElementById('password').value = 'password';
            document.getElementById('login').focus();
        }
    </script>
</body>
</html>
