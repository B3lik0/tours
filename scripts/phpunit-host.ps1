<#
.SYNOPSIS
  Runs PHPUnit with the host PHP against the shared MySQL container, one run at a time.

.DESCRIPTION
  Several workers share one machine and one MySQL server. A global mutex
  serializes test runs so they never overlap (less CPU/IO contention and no
  lock fights), a hard timeout kills runaway runs, and a bare "whole suite"
  run is refused: pass a test file/folder or --filter.

  Worker commands (one file, one folder or --filter) are unchanged. The
  coordinator may run the whole suite with -All, serially or with -Parallel.

  Parallel mode (coordinator only, -All -Parallel):
  - runs ParaTest with Laravel's parallel runner and the same environment as
    the serial runner; the whole run still holds the single global slot and
    the timeout kills the entire process tree;
  - every process gets its own database "<TestDb>_test_<n>" (for example
    tours_test_main_test_1) created on demand by Laravel and dropped at the
    end of the run;
  - compiled Blade views live under the system temp directory in a directory
    unique to this run, with a test_<n> subdirectory per process;
  - the next run recreates process databases 1..n, so leftovers from a killed
    run do not break it (see README "Pruebas en paralelo" for orphan tokens).

  Parallel mode calls ParaTest directly instead of `php artisan test
  --parallel`: Collision (the artisan test command) clears every DB_* variable
  found in .env before spawning the tests and mis-parses --without-tty, which
  would silently point the workers at the phpunit.xml database instead of the
  -TestDb database. It also disables Pao for the parallel branch because Pao
  replaces Laravel's parallel runner with its own and that runner never calls
  the process-level hooks that create/drop the per-process databases and view
  directories. Serial runs keep Pao (and its JSON output) unchanged.

.EXAMPLE
  # Workers: one file, one folder or a narrow filter (unchanged).
  powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_l13 tests/Feature/HomeTest.php
  powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_l13 tests/Feature/Admin --filter=Media

.EXAMPLE
  # Coordinator: whole suite serially (the default 300 s timeout is too short).
  powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_main -All -TimeoutSeconds 1800

.EXAMPLE
  # Coordinator: whole suite with 4 ParaTest processes (2 to 8 allowed).
  powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_main -All -Parallel -Processes 4 -TimeoutSeconds 900
#>
[CmdletBinding(PositionalBinding = $false)]
param(
    [Parameter(Mandatory = $true)][ValidatePattern('^tours_test(_[a-z0-9]+)*$')][string]$TestDb,
    [int]$TimeoutSeconds = 300,
    [int]$WaitSeconds = 900,
    [switch]$All,
    [switch]$Parallel,
    [ValidateRange(2, 8)][int]$Processes = 4,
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
if ($Parallel -and -not $All) {
    Write-Error 'Refused: -Parallel is only allowed together with -All (coordinator whole-suite runs).'
    exit 2
}
if ($PSBoundParameters.ContainsKey('Processes') -and -not $Parallel) {
    Write-Error 'Refused: -Processes requires -Parallel.'
    exit 2
}

if (-not (Test-Path 'vendor/autoload.php')) {
    Write-Error 'vendor/autoload.php not found: run this from the root of your worktree.'
    exit 2
}

$viewPath = $null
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

    if ($Parallel) {
        # A unique base under the system temp dir; Laravel appends test_<n>.
        $viewPath = Join-Path ([System.IO.Path]::GetTempPath()) ('tours-test-views-' + [guid]::NewGuid().ToString('N'))
        $env:VIEW_COMPILED_PATH = $viewPath
        $env:LARAVEL_PARALLEL_TESTING = '1'
        $env:LARAVEL_PARALLEL_TESTING_RECREATE_DATABASES = '1'
        $env:LARAVEL_PARALLEL_TESTING_DROP_DATABASES = '1'
        # Pao (agent output wrapper) replaces --runner with its own runner,
        # which skips Laravel's setUpProcess/tearDownProcess hooks (database
        # create/drop, per-process view dirs). Keep it for serial runs only.
        $env:PAO_DISABLE = '1'

        $phpArgs = @(
            '-d', 'extension=intl',
            'vendor/brianium/paratest/bin/paratest',
            '--configuration=phpunit.xml',
            "--processes=$Processes",
            '--runner=Illuminate\Testing\ParallelRunner',
            # ParaTest spawns its workers without our -d flag; pass intl through.
            '--passthru-php=-dextension=intl'
        ) + $Rest
        Write-Host "[phpunit-host] running in parallel with $Processes processes on $TestDb (databases ${TestDb}_test_1..${Processes})"
    } else {
        $phpArgs = @('-d', 'extension=intl', 'vendor/bin/phpunit') + $Rest
        Write-Host "[phpunit-host] running on $TestDb"
    }

    # Start-Process -PassThru does not expose ExitCode under Windows
    # PowerShell 5.1, so the runner would report success on every failure.
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = 'php'
    $psi.Arguments = (($phpArgs | ForEach-Object {
        if ($_ -match '[\s"]') { '"' + ($_ -replace '"', '\"') + '"' } else { $_ }
    }) -join ' ')
    $psi.UseShellExecute = $false
    $p = New-Object System.Diagnostics.Process
    $p.StartInfo = $psi
    [void] $p.Start()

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
    if ($viewPath -and (Test-Path -LiteralPath $viewPath)) {
        Remove-Item -LiteralPath $viewPath -Recurse -Force -ErrorAction SilentlyContinue
    }
}
