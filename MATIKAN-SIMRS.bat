@echo off
setlocal EnableExtensions
title Matikan Server SIMRS - Kelompok 7

echo ======================================================================
echo   MEMATIKAN SERVER SIMRS (PORT 8070)
echo ======================================================================
echo.

for /f "tokens=5" %%a in ('netstat -aon ^| findstr ":8070 " ^| findstr "LISTENING"') do (
    echo Menghentikan proses Web Server SIMRS (PID: %%a)...
    taskkill /F /PID %%a >nul 2>nul
)

echo Server web SIMRS di port 8070 telah dihentikan.
timeout /t 2 /nobreak >nul
endlocal
