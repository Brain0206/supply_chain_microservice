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
  echo Instal Bun dari https://bun.sh, lalu jalankan file ini lagi.
  pause
  exit /b 1
)

if not exist node_modules (
  echo Menginstal dependency...
  call bun install
  if errorlevel 1 (
    echo ERROR: Dependency gagal diinstal.
    pause
    exit /b 1
  )
)

call bun run setup-db
if errorlevel 1 (
  echo ERROR: Setup database gagal.
  pause
  exit /b 1
)

echo.
echo Memulai server API ms-04-retail pada http://127.0.0.1:8083...
echo.

call bun run start

if errorlevel 1 (
  echo.
  echo ERROR: Server aplikasi berhenti atau gagal dijalankan.
  pause
)
