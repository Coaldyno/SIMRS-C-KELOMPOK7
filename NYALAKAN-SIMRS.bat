@echo off
setlocal EnableExtensions
title SIMRS RSUD Sehat Sentosa - Kelompok 7
cd /d "%~dp0"

echo ======================================================================
echo   SIMRS RSUD SEHAT SENTOSA - INSTALASI RAWAT JALAN (KELOMPOK 7)
echo   Launcher Otomatis Satu Klik (TiDB Cloud / Local MySQL + Web Server)
echo ======================================================================
echo.

REM Prioritaskan Laravel Herd bila terpasang, serta tambahkan fallback XAMPP
if exist "%USERPROFILE%\.config\herd\bin\php.exe" set "PATH=%USERPROFILE%\.config\herd\bin;%PATH%"
if exist "C:\xampp\php\php.exe" set "PATH=%PATH%;C:\xampp\php"
if exist "D:\xampp\php\php.exe" set "PATH=%PATH%;D:\xampp\php"

where php >nul 2>nul
if errorlevel 1 goto NO_PHP

php -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);"
if errorlevel 1 goto OLD_PHP

cd /d "%~dp0backend"

echo [1/5] Memeriksa paket Backend Laravel...
if exist "vendor\autoload.php" goto VENDOR_READY

where composer >nul 2>nul
if errorlevel 1 goto NO_COMPOSER

echo       Menjalankan composer install pertama kali (mohon tunggu)...
call composer install --no-interaction
if errorlevel 1 goto SETUP_FAILED

:VENDOR_READY
echo       Paket Laravel siap.
echo.

echo [2/5] Memeriksa file konfigurasi .env...
if not exist ".env" (
    copy /Y ".env.example" ".env" >nul
    php artisan key:generate --ansi
)
echo       Konfigurasi .env siap.
echo.

echo [3/5] Memeriksa koneksi Database...
php database/ensure_db.php is-cloud
if not errorlevel 1 goto CHECK_CLOUD_DB

REM Mode MySQL Lokal (127.0.0.1:3306)
php database/ensure_db.php probe
if not errorlevel 1 goto MIGRATE_STEP

echo       MySQL lokal belum menyala. Mencoba menyalakan MySQL XAMPP otomatis...
if exist "C:\xampp\mysql\bin\mysqld.exe" (
    start "" /B "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini"
    timeout /t 4 /nobreak >nul
) else if exist "D:\xampp\mysql\bin\mysqld.exe" (
    start "" /B "D:\xampp\mysql\bin\mysqld.exe" --defaults-file="D:\xampp\mysql\bin\my.ini"
    timeout /t 4 /nobreak >nul
)

php database/ensure_db.php ensure
if errorlevel 1 goto NO_MYSQL
goto MIGRATE_STEP

:CHECK_CLOUD_DB
php database/ensure_db.php ensure
if errorlevel 1 goto CLOUD_DB_FAILED

:MIGRATE_STEP
echo.
echo [4/5] Menyiapkan tabel database dan data awal rumah sakit...
php artisan config:clear >nul 2>nul
php artisan migrate --force --ansi
if errorlevel 1 goto SETUP_FAILED

php -r "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); exit(App\Models\User::count() === 0 ? 1 : 0);" >nul 2>nul
if errorlevel 1 (
    echo       Mengisi data awal akun petugas, poliklinik, dokter, obat, dan ICD-10...
    php artisan db:seed --force --ansi
)

if not exist "public\build\manifest.json" (
    where npm >nul 2>nul
    if not errorlevel 1 (
        echo       Mem-build aset tampilan frontend...
        pushd "%~dp0frontend"
        call npm install --ignore-scripts
        call npm run build
        popd
    )
)
echo       Seluruh tabel dan data SIMRS siap digunakan.
echo.

echo [5/5] Menyalakan Web Server SIMRS di http://127.0.0.1:8070 ...
php -r "$fp = @fsockopen('127.0.0.1', 8070, $e, $s, 0.5); if ($fp) { fclose($fp); exit(0); } exit(1);" >nul 2>nul
if not errorlevel 1 goto ALREADY_RUNNING

echo.
echo ======================================================================
echo   SIMRS AKTIF DI: http://127.0.0.1:8070
echo   Akun Demo     : admin / loket / perawat / dokter / farmasi / kasir
echo   Kata Sandi    : password
echo   (Biarkan jendela ini tetap terbuka selama memakai aplikasi)
echo ======================================================================
echo.

start "" /B cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8070"
php artisan serve --host=127.0.0.1 --port=8070
goto END

:ALREADY_RUNNING
echo       Server sudah berjalan di port 8070. Membuka browser...
start "" "http://127.0.0.1:8070"
timeout /t 3 /nobreak >nul
goto END

:NO_PHP
echo [ERROR] PHP belum terdeteksi di laptop ini.
echo Silakan install Laravel Herd gratis di: https://herd.laravel.com/windows
echo (Otomatis memasang PHP 8.4, Composer, dan Node.js sekaligus).
echo.
pause
exit /b 1

:OLD_PHP
echo [ERROR] Versi PHP di laptop ini masih di bawah PHP 8.3:
php -v
echo.
echo Proyek Laravel 13 membutuhkan minimal PHP 8.3 atau 8.4.
echo Solusi paling mudah: install Laravel Herd gratis di https://herd.laravel.com/windows
echo.
pause
exit /b 1

:NO_COMPOSER
echo [ERROR] Composer belum terpasang di laptop ini.
echo Silakan install Composer (https://getcomposer.org) atau Laravel Herd (https://herd.laravel.com/windows).
echo.
pause
exit /b 1

:NO_MYSQL
echo [ERROR] Tidak dapat terhubung ke MySQL Lokal di 127.0.0.1:3306.
echo Silakan buka XAMPP Control Panel (atau DBngin) lalu klik START pada MySQL,
echo kemudian klik dua kali kembali file NYALAKAN-SIMRS.bat ini.
echo.
pause
exit /b 1

:CLOUD_DB_FAILED
echo [ERROR] Gagal terhubung ke Cloud Database (TiDB Cloud).
echo Pastikan laptop terhubung ke internet dan DB_HOST, DB_USERNAME, serta DB_PASSWORD
echo pada file backend\.env sudah sesuai dengan halaman Connect di TiDB Cloud.
echo.
pause
exit /b 1

:SETUP_FAILED
echo.
echo [ERROR] Terjadi kendala saat menyiapkan aplikasi. Periksa pesan di atas.
pause
exit /b 1

:END
endlocal
