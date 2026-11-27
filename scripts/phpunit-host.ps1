<#
.SYNOPSIS
  Runs PHPUnit with the host PHP against the shared MySQL container, one run at a time.

.DESCRIPTION
  Several workers share one machine and one MySQL server. A global mutex
  serializes test runs so they never overlap (less CPU/IO contention and no
  lock fights), a hard timeout kills runaway runs, and a bare "whole suite"
  run is refused: pass a test file/folder or --filter.

.EXAMPLE
  powershell -NoProfile -File C:\xampp\htdocs\tours\scripts\phpunit-host.ps1 -TestDb tours_test_l8a tests/Feature/Site/BookingWidgetTest.php
  powershell -NoProfile -File C:\xampp\htdocs\tours\scripts\phpunit-host.ps1 -TestDb tours_test_l8a --filter=CartBadge
  Add -All (coordinator only) to allow a run without a path or filter.
#>
[CmdletBinding(PositionalBinding = $false)]
param(
    [Parameter(Mandatory = $true)][ValidatePattern('^tours_test(_[a-z0-9]+)*$')][string]$TestDb,
    [int]$TimeoutSeconds = 300,
    [int]$WaitSeconds = 900,
    [switch]$All,
    [Parameter(ValueFromRemainingArguments = $true)][AllowEmptyCollection()][string[]]$Rest = @()
)

$ErrorActionPreference = 'Stop'

$hasTarget = $false
foreach ($arg in $Rest) {
    if ($arg -match '^--filter' -or $arg -match '^tests[\/]' -or $arg -match '\.php$') { $hasTarget = $true }
}
if (-not $hasTarget -and -not $All) {
    Write-Error 'Refused: pass a test file/folder (tests/...) or --filter=<name>. The whole suite is run only by the coordinator (-All).'
    exit 2
}

if (-not (Test-Path 'vendor/autoload.php')) {
    Write-Error 'vendor/autoload.php not found: run this from the root of your worktree.'
    exit 2
}

$mutex = New-Object System.Threading.Mutex($false, 'Global\tours-phpunit')
$acquired = $false
try {
    Write-Host "[phpunit-host] waiting for the test slot (max $WaitSeconds s)..."
    try { $acquired = $mutex.WaitOne($WaitSeconds * 1000) } catch [System.Threading.AbandonedMutexException] { $acquired = $true }
    if (-not $acquired) { Write-Error 'Timed out waiting for the test slot.'; exit 3 }

    $env:APP_ENV = 'testing'
    $env:DB_HOST = '127.0.0.1'
    $env:DB_PORT = '3308'
    $env:DB_USERNAME = 'tours_worker'
    $env:DB_PASSWORD = 'tours_dev'
    $env:DB_DATABASE = $TestDb

    $phpArgs = @('-d', 'extension=intl', 'vendor/bin/phpunit') + $Rest
    Write-Host "[phpunit-host] running on $TestDb"
    $p = Start-Process -FilePath 'php' -ArgumentList $phpArgs -NoNewWindow -PassThru
    if (-not $p.WaitForExit($TimeoutSeconds * 1000)) {
        & taskkill /T /F /PID $p.Id | Out-Null
        Write-Error "Killed: the run exceeded $TimeoutSeconds s."
        exit 124
    }
    exit $p.ExitCode
}
finally {
    if ($acquired) { $mutex.ReleaseMutex() }
    $mutex.Dispose()
}
