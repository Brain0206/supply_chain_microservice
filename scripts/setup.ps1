# Windows counterpart of setup.sh: installs dependencies, creates missing .env
# files and databases, loads seed data. Existing .env values are kept.
#   powershell -ExecutionPolicy Bypass -File scripts\setup.ps1 [-Fresh]
# -Fresh recreates the ms_02..ms_07 databases; the gateway's database is always kept.
param([switch]$Fresh)

$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
. (Join-Path $PSScriptRoot 'common.ps1')

foreach ($tool in 'php', 'bun', 'uv') {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { throw "Missing required tool: $tool" }
}
$PhpTool = Get-PhpTool

function Invoke-Checked {
    param([string]$Command, [string[]]$Arguments)
    & $Command @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Failed: $Command $($Arguments -join ' ')" }
}

function Get-EnvValue([string]$File, [string]$Key) {
    $value = ''
    foreach ($line in [IO.File]::ReadAllLines((Resolve-Path $File))) {
        if ($line.StartsWith("$Key=")) { $value = $line.Substring($Key.Length + 1).Trim().Trim('"') }
    }
    return $value
}

function Set-EnvValue([string]$File, [string]$Key, [string]$Value) {
    $path = (Resolve-Path $File).Path
    $lines = New-Object System.Collections.Generic.List[string]
    $found = $false
    foreach ($line in [IO.File]::ReadAllLines($path)) {
        if ($line.StartsWith("$Key=")) { $lines.Add("$Key=$Value"); $found = $true } else { $lines.Add($line) }
    }
    if (-not $found) { $lines.Add("$Key=$Value") }
    # No byte order mark: the services' .env readers would treat it as part of the first key.
    [IO.File]::WriteAllLines($path, $lines, (New-Object System.Text.UTF8Encoding($false)))
}

# Sets a key only when it is empty, missing or still a placeholder.
function Set-EnvDefault([string]$File, [string]$Key, [string]$Value) {
    $current = Get-EnvValue $File $Key
    if ($current -eq '' -or $current.StartsWith('replace-with')) { Set-EnvValue $File $Key $Value }
}

function Initialize-Env { if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' } }

function New-Secret {
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $_.ToString('x2') })
}

$FreshArgs = @()
$PhpFreshArgs = @()
if ($Fresh) {
    $FreshArgs = @('--fresh')
    # pun and composer forward flags to a script only after "--".
    $PhpFreshArgs = @('--', '--fresh')
}

Push-Location $Root
try {
    Write-Host '== gateway'
    Set-Location (Join-Path $Root 'ms_01_gateway')
    # lcobucci/jwt does not yet declare support for PHP 8.6.
    Invoke-Checked $PhpTool @('install', '--ignore-platform-req=php')
    Invoke-Checked 'bun' @('install', '--frozen-lockfile')
    Invoke-Checked 'bun' @('run', 'build')
    Initialize-Env
    Set-EnvDefault '.env' 'DEMO_PASSWORD' 'Demo-123!'
    Set-EnvDefault '.env' 'OWNER_PASSWORD' 'ChangeMe-123!'
    if ((Get-EnvValue '.env' 'APP_KEY') -eq '') { Invoke-Checked 'php' @('artisan', 'key:generate', '--force') }
    if ((Get-EnvValue '.env' 'JWT_SECRET') -eq '') { Invoke-Checked 'php' @('artisan', 'jwt:secret', '--force') }
    Invoke-Checked 'php' @('artisan', 'migrate', '--seed', '--force')
    $JwtSecret = Get-EnvValue '.env' 'JWT_SECRET'

    foreach ($service in 'ms_02_commodity', 'ms_03_payment', 'ms_04_retail') {
        Write-Host "== $service"
        Set-Location (Join-Path $Root $service)
        Initialize-Env
        Invoke-Checked 'bun' @('install', '--frozen-lockfile')
        # The commodity API verifies gateway tokens, so the secrets must match.
        if ($service -eq 'ms_02_commodity') { Set-EnvValue '.env' 'JWT_SECRET' $JwtSecret }
        Invoke-Checked 'bun' (@('run', 'setup-db') + $FreshArgs)
    }

    Write-Host '== ms_05_distribution'
    Set-Location (Join-Path $Root 'ms_05_distribution')
    Initialize-Env
    Invoke-Checked 'uv' @('sync', '--frozen')
    Invoke-Checked 'uv' (@('run', 'setup_db.py') + $FreshArgs)

    Write-Host '== ms_06_warehouse'
    Set-Location (Join-Path $Root 'ms_06_warehouse')
    Initialize-Env
    foreach ($key in 'OWNER_TOKEN', 'WAREHOUSE_MANAGER_TOKEN', 'EVENT_CONSUMER_TOKEN') { Set-EnvDefault '.env' $key (New-Secret) }
    Invoke-Checked $PhpTool (@(Get-RunArgs 'setup-db') + $PhpFreshArgs)

    Write-Host '== ms_07_supplier'
    Set-Location (Join-Path $Root 'ms_07_supplier')
    Initialize-Env
    foreach ($key in 'OWNER_TOKEN', 'SUPPLIER_ADMIN_TOKEN', 'WAREHOUSE_MANAGER_TOKEN', 'EVENT_CONSUMER_TOKEN') { Set-EnvDefault '.env' $key (New-Secret) }
    Set-EnvDefault '.env' 'SUPPLIER_ADMIN_ID' '30000000-0000-4000-8000-000000000001'
    Invoke-Checked $PhpTool (@(Get-RunArgs 'setup-db') + $PhpFreshArgs)

    Write-Host '== gateway: tokens for the web UI'
    Set-Location (Join-Path $Root 'ms_01_gateway')
    Set-EnvValue '.env' 'WAREHOUSE_OWNER_TOKEN' (Get-EnvValue '../ms_06_warehouse/.env' 'OWNER_TOKEN')
    Set-EnvValue '.env' 'WAREHOUSE_MANAGER_TOKEN' (Get-EnvValue '../ms_06_warehouse/.env' 'WAREHOUSE_MANAGER_TOKEN')
    Set-EnvValue '.env' 'SUPPLIER_OWNER_TOKEN' (Get-EnvValue '../ms_07_supplier/.env' 'OWNER_TOKEN')
    Set-EnvValue '.env' 'SUPPLIER_ADMIN_TOKEN' (Get-EnvValue '../ms_07_supplier/.env' 'SUPPLIER_ADMIN_TOKEN')
    Set-EnvValue '.env' 'SUPPLIER_WAREHOUSE_TOKEN' (Get-EnvValue '../ms_07_supplier/.env' 'WAREHOUSE_MANAGER_TOKEN')
}
finally {
    Pop-Location
}

Write-Host ''
Write-Host 'Done. Start everything with scripts\dev.ps1'
