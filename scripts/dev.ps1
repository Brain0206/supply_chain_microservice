# Windows counterpart of dev.sh: starts the gateway (API and web UI) and the six
# service APIs on 127.0.0.1. Ctrl+C stops them all. Logs are written to logs\.
#   powershell -ExecutionPolicy Bypass -File scripts\dev.ps1
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
. (Join-Path $PSScriptRoot 'common.ps1')

$PhpTool = Get-PhpTool
$Logs = Join-Path $Root 'logs'
New-Item -ItemType Directory -Force -Path $Logs | Out-Null
$OnWindows = $env:OS -eq 'Windows_NT'
$Processes = @()

function Start-Service([string]$Name, [string]$Directory, [string]$Command, [string[]]$Arguments) {
    $path = (Get-Command $Command -CommandType Application | Select-Object -First 1).Source
    return Start-Process -FilePath $path -ArgumentList $Arguments -PassThru -NoNewWindow `
        -WorkingDirectory (Join-Path $Root $Directory) `
        -RedirectStandardOutput (Join-Path $Logs "$Name.log") `
        -RedirectStandardError (Join-Path $Logs "$Name.error.log")
}

try {
    $Processes += Start-Service 'gateway' 'ms_01_gateaway' $PhpTool (Get-RunArgs 'serve')
    $Processes += Start-Service 'commodity' 'ms_02_commodity' 'bun' @('server.js')
    $Processes += Start-Service 'payment' 'ms_03_payment' 'bun' @('server.js')
    $Processes += Start-Service 'retail' 'ms_04_retail' 'bun' @('src/server.js')
    $Processes += Start-Service 'distribution' 'ms_05_distribution' 'uv' @('run', 'app.py')
    $Processes += Start-Service 'warehouse' 'ms_06_warehouse' $PhpTool (Get-RunArgs 'serve')
    $Processes += Start-Service 'supplier' 'ms_07_supplyer' $PhpTool (Get-RunArgs 'serve')

    Write-Host 'Web UI and API gateway  http://127.0.0.1:8000'
    Write-Host ''
    Write-Host 'Service APIs: commodity :8081, payment :8082, retail :8083,'
    Write-Host 'distribution :8084, warehouse :8085, supplier :8086'
    Write-Host ''
    Write-Host 'Logs in logs\. Press Ctrl+C to stop.'

    while ($true) { Start-Sleep -Seconds 1 }
}
finally {
    # Each service may have child processes (php, python), so stop the whole tree.
    foreach ($process in $Processes) {
        if ($process.HasExited) { continue }
        if ($OnWindows) { taskkill /T /F /PID $process.Id | Out-Null } else { $process.Kill($true) }
    }
}
