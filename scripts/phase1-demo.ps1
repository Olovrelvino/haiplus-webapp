[CmdletBinding()]
param([ValidateRange(49152,65535)][int] $Port = 54080)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$workspace = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$run = Join-Path $workspace ('storage/app/testing/registration-e2e/' + [Guid]::NewGuid().ToString('N'))
$saved = @{}
$password = Read-Host 'Kata sandi khusus akun demo (12-72 byte, huruf besar/kecil dan angka)' -AsSecureString
$pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password)
try {
    foreach ($name in @('APP_ENV','HAI_E2E_RUN','HAI_E2E_ORIGIN','HAI_E2E_NO_PROGRAM','HAI_DEMO_PASSWORD')) {
        $saved[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
    }
    foreach ($folder in @('','views','cache','storage/logs','storage/framework/sessions','storage/framework/cache/data')) {
        [void] (New-Item -ItemType Directory -Path (Join-Path $run $folder) -Force)
    }
    [IO.File]::WriteAllText((Join-Path $run 'database.sqlite'), '')
    [IO.File]::WriteAllText((Join-Path $run 'isolation.marker'), (Split-Path $run -Leaf))
    $env:APP_ENV = 'testing'
    $env:HAI_E2E_RUN = $run
    $env:HAI_E2E_ORIGIN = "http://127.0.0.1:$Port"
    $env:HAI_E2E_NO_PROGRAM = '0'
    $env:HAI_DEMO_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    Push-Location $workspace
    try {
        & php tests/Browser/prepare.php --demo
        if ($LASTEXITCODE -ne 0) { throw 'Demo preparation failed; ordinary development database was not used.' }
        Write-Host "Demo Phase 1: http://127.0.0.1:$Port/#/login"
        Write-Host 'Akun sintetis: demo-ops@example.test / demo-kol@example.test. Gunakan kata sandi yang baru Anda masukkan.'
        Write-Host 'SQLite, file privat, sesi dan cache terpisah. Ctrl+C untuk menghentikan server; data demo disimpan lokal.'
        & php -S "127.0.0.1:$Port" -t public tests/Browser/router.php
    } finally { Pop-Location }
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
    foreach ($name in $saved.Keys) { [Environment]::SetEnvironmentVariable($name, $saved[$name], 'Process') }
}
