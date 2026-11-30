<#
.SYNOPSIS
  Read-only inspection for Graphify, Ponytail, and Antislop traces in a local Codex/Laravel project.
.DESCRIPTION
  A match is evidence of a trace, NOT proof that an integration is installed, connected, or working.
  Does not install packages, execute tool-specific commands, or change files.
.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\audit-hai-tools.ps1 -ProjectPath 'C:\laragon\www\hai_plus'
#>
param(
    [string]$ProjectPath = 'C:\laragon\www\hai_plus'
)

$ErrorActionPreference = 'Continue'
$project = Resolve-Path -LiteralPath $ProjectPath -ErrorAction SilentlyContinue
if (-not $project) {
    Write-Error "Folder not found: $ProjectPath"
    exit 1
}
$project = $project.Path
$patterns = @{
    Graphify = '(?i)graphify'
    Ponytail = '(?i)ponytail'
    Antislop = '(?i)anti[-_ ]?slop'
}
$findings = @{}
foreach ($name in $patterns.Keys) { $findings[$name] = New-Object 'System.Collections.Generic.List[string]' }

function Add-Evidence([string]$Location, [string]$Value) {
    foreach ($name in $patterns.Keys) {
        if ($Value -match $patterns[$name]) {
            $findings[$name].Add($Location)
        }
    }
}

Write-Host "Project: $project" -ForegroundColor Cyan
Write-Host 'This audit is read-only. Results show traces, not guaranteed readiness.'

# 1. Commands available on PATH.
foreach ($name in @('graphify', 'ponytail', 'antislop', 'anti-slop')) {
    $command = Get-Command $name -ErrorAction SilentlyContinue
    if ($command) {
        Write-Host "PATH command: $name => $($command.Source)"
        Add-Evidence 'Command found on PATH (may be global)' $name
    }
}

# 2. Relevant top-level files and selected project/global config directories (excludes env files and dependencies).
$files = New-Object 'System.Collections.Generic.List[string]'
foreach ($relative in @('AGENTS.md', 'DESIGN.md', 'composer.json', 'package.json', 'codex.toml', '.mcp.json', '.codex/config.toml', '.git/config')) {
    $path = Join-Path $project $relative
    if (Test-Path -LiteralPath $path -PathType Leaf) { $files.Add($path) }
}
foreach ($relative in @('.agents', '.codex', '.claude', 'tools', 'scripts')) {
    $dir = Join-Path $project $relative
    if (Test-Path -LiteralPath $dir -PathType Container) {
        Get-ChildItem -LiteralPath $dir -Recurse -File -Force -ErrorAction SilentlyContinue |
            Where-Object { $_.Length -lt 524288 -and $_.Name -notmatch '^\.env' } |
            ForEach-Object { $files.Add($_.FullName) }
    }
}
foreach ($relative in @('.codex\config.toml', '.codex\AGENTS.md')) {
    $path = Join-Path $env:USERPROFILE $relative
    if (Test-Path -LiteralPath $path -PathType Leaf) { $files.Add($path) }
}
foreach ($path in $files) {
    Add-Evidence "Filename: $path" ([System.IO.Path]::GetFileName($path))
    try {
        $hits = Select-String -LiteralPath $path -Pattern 'graphify|ponytail|anti[-_ ]?slop' -ErrorAction SilentlyContinue
        foreach ($hit in $hits) {
            Add-Evidence "Config reference: $($hit.Path):$($hit.LineNumber)" $hit.Line
        }
    } catch { }
}

# 3. Common local/global install locations by folder name only.
foreach ($base in @(
    (Join-Path $project 'node_modules'),
    (Join-Path $project 'vendor'),
    (Join-Path $project '.agents\skills'),
    (Join-Path $env:USERPROFILE '.agents\skills'),
    (Join-Path $env:USERPROFILE '.codex\skills')
)) {
    if (Test-Path -LiteralPath $base -PathType Container) {
        Get-ChildItem -LiteralPath $base -Directory -ErrorAction SilentlyContinue | ForEach-Object {
            Add-Evidence "Directory: $($_.FullName)" $_.Name
        }
    }
}

# 4. Git hook contents; supports regular .git/hooks and custom core.hooksPath.
$inGit = & git -C $project rev-parse --is-inside-work-tree 2>$null
if ($LASTEXITCODE -eq 0 -and $inGit -eq 'true') {
    Write-Host 'Git repository: YES'
    $hookPaths = New-Object 'System.Collections.Generic.List[string]'
    $gitHooks = (& git -C $project rev-parse --git-path hooks 2>$null | Select-Object -First 1)
    if ($gitHooks) {
        if (-not [System.IO.Path]::IsPathRooted($gitHooks)) { $gitHooks = Join-Path $project $gitHooks }
        $hookPaths.Add($gitHooks)
    }
    $customHooks = (& git -C $project config --get core.hooksPath 2>$null | Select-Object -First 1)
    if ($customHooks) {
        if (-not [System.IO.Path]::IsPathRooted($customHooks)) { $customHooks = Join-Path $project $customHooks }
        $hookPaths.Add($customHooks)
        Write-Host "Custom core.hooksPath: $customHooks"
    }
    foreach ($hookDir in ($hookPaths | Sort-Object -Unique)) {
        Write-Host "Inspecting Git hooks: $hookDir"
        if (Test-Path -LiteralPath $hookDir -PathType Container) {
            Get-ChildItem -LiteralPath $hookDir -File -Force -ErrorAction SilentlyContinue |
                Where-Object { $_.Length -lt 524288 -and $_.Name -notlike '*.sample' } |
                ForEach-Object {
                    try {
                        $hits = Select-String -LiteralPath $_.FullName -Pattern 'graphify|ponytail|anti[-_ ]?slop' -ErrorAction SilentlyContinue
                        foreach ($hit in $hits) {
                            Add-Evidence "Git hook: $($hit.Path):$($hit.LineNumber)" $hit.Line
                        }
                    } catch { }
                }
        }
    }
} else {
    Write-Host 'Git repository: NO (or git command unavailable)'
}

Write-Host "`n--- RESULT: Evidence found ---" -ForegroundColor Cyan
foreach ($name in @('Graphify','Ponytail','Antislop')) {
    $unique = @($findings[$name] | Sort-Object -Unique)
    if ($unique.Count -eq 0) {
        Write-Host "$name : NO TRACE in inspected locations (not proof of absence)" -ForegroundColor Yellow
    } else {
        Write-Host "$name : TRACE FOUND ($($unique.Count))" -ForegroundColor Green
        $unique | ForEach-Object { Write-Host "  - $_" }
    }
}
Write-Host "`nNext: inspect each tool's actual README/config, then test only documented local commands."
