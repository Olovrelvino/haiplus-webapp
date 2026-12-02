[CmdletBinding()]
param(
    [ValidateSet('Module', 'Api', 'Regression', 'MySql', 'MySqlApi')]
    [string] $Scope = 'Api',
    [string] $Module = ''
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$workspace = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$phpCommand = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
$php = if ($phpCommand) { $phpCommand.Source } else { 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' }
$savedPao = [Environment]::GetEnvironmentVariable('PAO_DISABLE', 'Process')
[Environment]::SetEnvironmentVariable('PAO_DISABLE', 'true', 'Process')
Push-Location $workspace
try {
    if (Test-Path -LiteralPath 'bootstrap/cache/config.php') {
        throw 'Cached configuration blocks testing. No database was opened.'
    }
    if ($Scope -eq 'Module' -and $Module -notmatch '^[A-Za-z][A-Za-z0-9_]*$') {
        throw 'Module must be a test class or a simple class-name fragment, e.g. HaiRewardCatalogTest.'
    }
    $runner = @('vendor/phpunit/phpunit/phpunit', '--configuration', 'phpunit.xml', '--no-output', '--fail-on-risky', '--fail-on-warning', '--fail-on-empty-test-suite')
    & $php @runner --filter TestingDatabaseIsolationTest
    if ($LASTEXITCODE -ne 0) { throw 'Testing isolation preflight failed. No target tests executed.' }
    if ($Scope -eq 'MySqlApi') {
        & (Join-Path $PSScriptRoot 'phase2-mysql.ps1') -Api -Filter $Module
    } elseif ($Scope -eq 'MySql') {
        & (Join-Path $PSScriptRoot 'phase2-mysql.ps1') -Filter $Module
    } else {
        if ($Scope -eq 'Api') { $runner += 'tests/Feature/Api' }
        if ($Scope -eq 'Module') { $runner += @('tests/Feature/Api', '--filter', $Module) }
        & $php @runner
        if ($LASTEXITCODE -ne 0) { throw 'Tests failed; see sanitized api-test records in storage/logs/api-testing/.' }
    }
} finally {
    [Environment]::SetEnvironmentVariable('PAO_DISABLE', $savedPao, 'Process')
    Pop-Location
}
