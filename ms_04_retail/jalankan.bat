@echo off
setlocal
cd /d "%~dp0"

title Aplikasi Retail Ms-04
echo ======================================
echo  Menyiapkan Aplikasi Ms-04 Retail
echo ======================================
echo.

where bun >nul 2>nul
if errorlevel 1 (
  echo ERROR: Bun belum terpasang atau belum dikenali.
  pause
  exit /b 1
)

if not exist node_modules (
  echo Menginstal dependency dengan Bun...
  call bun install
  if errorlevel 1 (
    echo ERROR: Dependency gagal diinstal.
    pause
    exit /b 1
  )
)

echo Database SQLite dibuat otomatis di database\retail.sqlite.
echo Memulai service Retail pada http://localhost:8083.
echo.

start "" "http://localhost:8083"
call bun run start

if errorlevel 1 (
  echo.
  echo ERROR: Server aplikasi berhenti atau gagal dijalankan.
  pause
)
