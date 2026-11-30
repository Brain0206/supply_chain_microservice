@echo off
setlocal
cd /d "%~dp0"

title Aplikasi Toko Mawar Beracun
echo ======================================
echo  Menyiapkan Aplikasi Ms-04 Retail
echo ======================================
echo.

where node >nul 2>nul
if errorlevel 1 (
  echo ERROR: Node.js belum terpasang atau belum dikenali.
  echo Instal Node.js versi 18 atau lebih baru, lalu jalankan file ini lagi.
  pause
  exit /b 1
)

if not exist node_modules (
  echo Menginstal dependency Node.js...
  call npm.cmd install
  if errorlevel 1 (
    echo ERROR: Dependency gagal diinstal.
    pause
    exit /b 1
  )
)

set "MYSQL="
set "MYSQLADMIN="
if exist "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" (
  set "MYSQL=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe"
  set "MYSQLADMIN=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqladmin.exe"
) else if exist "C:\xampp\mysql\bin\mysql.exe" (
  set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
  set "MYSQLADMIN=C:\xampp\mysql\bin\mysqladmin.exe"
)

if not defined MYSQL (
  echo ERROR: MySQL Laragon atau XAMPP tidak ditemukan.
  echo Pastikan Laragon atau XAMPP sudah terpasang.
  pause
  exit /b 1
)

"%MYSQLADMIN%" --host=localhost --port=3306 --user=root ping >nul 2>nul
if errorlevel 1 (
  echo MySQL belum aktif.
  if exist "C:\laragon\laragon.exe" (
    echo Membuka Laragon... tekan Start All, lalu kembali ke jendela ini.
    start "" "C:\laragon\laragon.exe"
  ) else if exist "C:\xampp\xampp-control.exe" (
    echo Membuka XAMPP... tekan Start pada MySQL, lalu kembali ke jendela ini.
    start "" "C:\xampp\xampp-control.exe"
  )
  pause
)

"%MYSQLADMIN%" --host=localhost --port=3306 --user=root ping >nul 2>nul
if errorlevel 1 (
  echo ERROR: MySQL masih belum dapat dijangkau di localhost:3306.
  echo Aktifkan MySQL di Laragon atau XAMPP, lalu jalankan file ini lagi.
  pause
  exit /b 1
)

set "HAS_RETAIL_TABLE="
for /f "delims=" %%A in ('"%MYSQL%" --host=localhost --port=3306 --user=root --batch --skip-column-names -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='db_retail' AND table_name='retails';" 2^>nul') do set "HAS_RETAIL_TABLE=%%A"

if "%HAS_RETAIL_TABLE%"=="1" (
  echo Database db_retail sudah tersedia. Data yang ada akan dipertahankan.
) else if "%HAS_RETAIL_TABLE%"=="0" (
  echo Menyiapkan database dan data contoh...
  "%MYSQL%" --host=localhost --port=3306 --user=root < "migrations\0001_init.sql"
  if errorlevel 1 (
    echo ERROR: Setup database gagal.
    echo Periksa koneksi MySQL atau password root.
    pause
    exit /b 1
  )
) else (
  echo ERROR: Tidak dapat memeriksa database db_retail.
  echo Pastikan MySQL aktif dan akun root dapat digunakan.
  pause
  exit /b 1
)

echo.
echo Memulai server aplikasi...
echo Setelah muncul alamat http://localhost:3004, browser akan dibuka.
echo.

start "" "http://localhost:3004"
call npm.cmd start

if errorlevel 1 (
  echo.
  echo ERROR: Server aplikasi berhenti atau gagal dijalankan.
  pause
)
