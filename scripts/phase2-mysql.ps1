[CmdletBinding()]
param(
    [switch] $CheckOnly,
    [string] $Filter = '',
    [switch] $Api
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$workspace = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$mysqld = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe'
$phpCommand = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
$php = if ($phpCommand) { $phpCommand.Source } else { 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' }
$server = $null
$savedEnvironment = @{}
$environmentValues = @{}
$savedPao = [Environment]::GetEnvironmentVariable('PAO_DISABLE', 'Process')
[Environment]::SetEnvironmentVariable('PAO_DISABLE', 'true', 'Process')

function Assert-WorkspacePath([string] $Path) {
    $absolute = [IO.Path]::GetFullPath($Path)
    if (-not $absolute.StartsWith($workspace + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) {
        throw 'Disposable MySQL path escaped the workspace.'
    }
    $cursor = $absolute
    while ($cursor) {
        if (Test-Path -LiteralPath $cursor) {
            $item = Get-Item -LiteralPath $cursor -Force
            if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) {
                throw 'Disposable MySQL paths cannot contain junctions or symlinks.'
            }
        }
        $cursor = Split-Path -Parent $cursor
    }
}

function Start-HiddenMySql([string[]] $Arguments, [string] $Directory) {
    $start = [Diagnostics.ProcessStartInfo]::new()
    $start.FileName = $mysqld
    $start.Arguments = $Arguments -join ' '
    $start.WorkingDirectory = $Directory
    $start.UseShellExecute = $false
    $start.CreateNoWindow = $true
    $start.WindowStyle = [Diagnostics.ProcessWindowStyle]::Hidden
    return [Diagnostics.Process]::Start($start)
}

Push-Location $workspace
try {
    if (-not (Test-Path -LiteralPath $mysqld -PathType Leaf)) {
        throw 'Required local MySQL 8.4.3 executable is unavailable.'
    }
    if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
        throw 'PHP CLI executable is unavailable.'
    }
    if (Test-Path -LiteralPath 'bootstrap/cache/config.php') {
        throw 'Cached configuration must be removed by its owner before running this harness.'
    }
    $parseErrors = $null
    $parseTokens = $null
    [void] [Management.Automation.Language.Parser]::ParseFile($PSCommandPath, [ref] $parseTokens, [ref] $parseErrors)
    if ($parseErrors.Count -gt 0) { throw 'PowerShell syntax check failed.' }
    foreach ($file in Get-ChildItem -LiteralPath 'tests/MySql' -Filter '*.php') {
        & $php -l $file.FullName
        if ($LASTEXITCODE -ne 0) { throw 'PHP syntax check failed.' }
    }
    & $php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml --no-output --filter IsolationSafetyTest
    if ($LASTEXITCODE -ne 0) { throw 'Disposable MySQL safety checks failed.' }
    & $php vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --no-output --filter TestingDatabaseIsolationTest
    if ($LASTEXITCODE -ne 0) { throw 'Ordinary SQLite isolation check failed.' }
    if ($CheckOnly) { return }

    $runId = [Guid]::NewGuid().ToString('N')
    $run = Join-Path $workspace "storage/app/testing/mysql-phase2/$runId"
    $datadir = Join-Path $run 'data'
    Assert-WorkspacePath $run
    [void] [IO.Directory]::CreateDirectory($run)
    Assert-WorkspacePath $run
    $listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
    $listener.Start()
    $port = $listener.LocalEndpoint.Port
    $listener.Stop()
    if ($port -lt 49152) { throw 'Allocated port is outside the disposable ephemeral range.' }

    $initializeArguments = @('--no-defaults', '--initialize-insecure', ('--basedir="' + (Split-Path -Parent (Split-Path -Parent $mysqld)) + '"'), ('--datadir="' + $datadir + '"'), ('--log-error="' + $run + '/initialize.log"'))
    $initializer = Start-HiddenMySql $initializeArguments $run
    if (-not $initializer.WaitForExit(60000)) {
        $initializer.Kill()
        throw 'Disposable MySQL initialization timed out.'
    }
    if ($initializer.ExitCode -ne 0) { throw "Disposable MySQL initialization failed; inspect $run/initialize.log" }
    Assert-WorkspacePath $datadir

    $randomBytes = New-Object byte[] 32
    $random = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $random.GetBytes($randomBytes) } finally { $random.Dispose() }
    $token = ([BitConverter]::ToString($randomBytes)).Replace('-', '').ToLowerInvariant()
    $environmentValues = @{
        APP_ENV = 'testing'
        PHASE2_MYSQL_DATADIR = $datadir.Replace('\', '/')
        PHASE2_MYSQL_TOKEN = $token
        PHASE2_MYSQL_PORT = [string] $port
        PHASE2_MYSQL_SCHEMA = "hai_phase2_$runId"
    }
    $sentinel = @{datadir = $environmentValues.PHASE2_MYSQL_DATADIR; token = $token; port = $port; schema = $environmentValues.PHASE2_MYSQL_SCHEMA}
    [IO.File]::WriteAllText((Join-Path $datadir '.phase2-mysql.json'), ($sentinel | ConvertTo-Json), [Text.UTF8Encoding]::new($false))
    foreach ($name in $environmentValues.Keys) {
        $savedEnvironment[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        [Environment]::SetEnvironmentVariable($name, $environmentValues[$name], 'Process')
    }

    $serverArguments = @('--no-defaults', ('--basedir="' + (Split-Path -Parent (Split-Path -Parent $mysqld)) + '"'), ('--datadir="' + $datadir + '"'), "--port=$port", '--bind-address=127.0.0.1', '--mysqlx=OFF', '--skip-named-pipe', '--skip-shared-memory', '--skip-log-bin', '--local-infile=0', '--secure-file-priv=NULL', '--event-scheduler=OFF', '--innodb-buffer-pool-size=64M', '--max-connections=32', ('--pid-file="' + $run + '/mysqld.pid"'), ('--log-error="' + $run + '/mysqld.log"'))
    $server = Start-HiddenMySql $serverArguments $run
    $ready = $false
    for ($attempt = 0; $attempt -lt 100; $attempt++) {
        if ($server.HasExited) { throw "Disposable MySQL exited; inspect $run/mysqld.log" }
        try {
            $client = [Net.Sockets.TcpClient]::new()
            $client.Connect('127.0.0.1', $port)
            $ready = $true
        } catch {
            Start-Sleep -Milliseconds 200
        } finally {
            if ($client) { $client.Dispose() }
        }
        if ($ready) { break }
    }
    if (-not $ready) { throw 'Disposable MySQL did not become ready.' }
    & $php tests/MySql/console.php prepare
    if ($LASTEXITCODE -ne 0) { throw 'Verified disposable database preparation failed.' }
    Write-Output "Disposable MySQL verified on loopback port $port; artifacts: $run"
    $configuration = if ($Api) { 'phpunit.mysql-api.xml' } else { 'phpunit.mysql.xml' }
    $testArguments = @('vendor/phpunit/phpunit/phpunit', '--configuration', $configuration, '--no-output', '--fail-on-risky', '--fail-on-warning', '--fail-on-empty-test-suite')
    if ($Filter) { $testArguments += @('--filter', $Filter) }
    & $php @testArguments
    if ($LASTEXITCODE -ne 0) { throw 'Disposable MySQL tests failed.' }
} finally {
    try {
        if ($server -and -not $server.HasExited) {
            & $php tests/MySql/console.php shutdown
            if (-not $server.WaitForExit(10000)) {
                $server.Kill()
                $server.WaitForExit()
            }
            Write-Output 'Disposable MySQL process stopped; data retained for inspection.'
        }
    } finally {
        foreach ($name in $savedEnvironment.Keys) {
            [Environment]::SetEnvironmentVariable($name, $savedEnvironment[$name], 'Process')
        }
        [Environment]::SetEnvironmentVariable('PAO_DISABLE', $savedPao, 'Process')
        Pop-Location
    }
}
