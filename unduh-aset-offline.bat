@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo.
echo  Mengunduh Alpine.js (hanya SEKALI, butuh internet)...
if not exist "public\js" mkdir "public\js"
curl.exe -L --fail -s -o "public\js\alpine.min.js" "https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"
if errorlevel 1 powershell -NoProfile -Command "Invoke-WebRequest -UseBasicParsing 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js' -OutFile 'public\js\alpine.min.js'"
for %%A in ("public\js\alpine.min.js") do set SIZE=%%~zA
if not defined SIZE goto gagal
if %SIZE% LSS 20000 goto gagal
echo.
echo  BERHASIL. Setelah ini website bisa dipakai tanpa internet.
echo  Muat ulang browser dengan Ctrl+F5.
pause
exit /b 0
:gagal
del "public\js\alpine.min.js" >nul 2>&1
echo.
echo  GAGAL mengunduh. Periksa koneksi internet lalu jalankan file ini lagi.
pause
exit /b 1
