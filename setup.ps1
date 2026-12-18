$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$laravelDir = Join-Path $root "laravel"
$pythonDir = Join-Path $root "python-service"

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    throw "Composer tidak ditemukan. Aktifkan Laragon atau pasang Composer, lalu ulangi."
}
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw "PHP tidak ditemukan. Buka terminal Laragon agar PHP masuk PATH."
}
if (-not (Get-Command python -ErrorAction SilentlyContinue)) {
    throw "Python tidak ditemukan. Pasang Python 3.10-3.12 dan aktifkan Add to PATH."
}

if (-not (Test-Path $laravelDir)) {
    composer create-project laravel/laravel $laravelDir
} elseif (-not (Test-Path (Join-Path $laravelDir "artisan"))) {
    throw "Folder laravel sudah ada tetapi bukan proyek Laravel. Amankan/rename folder itu lalu jalankan ulang."
}

$overlay = Join-Path $root "laravel-overlay"
Copy-Item (Join-Path $overlay "*") $laravelDir -Recurse -Force

Push-Location $pythonDir
python -m venv .venv
& .\.venv\Scripts\python.exe -m pip install --upgrade pip
& .\.venv\Scripts\python.exe -m pip install -r requirements.txt
Pop-Location

Write-Host ""
Write-Host "Setup awal selesai."
Write-Host "Selanjutnya buat database healthmotion_ai, atur laravel\.env, lalu jalankan php artisan migrate."
