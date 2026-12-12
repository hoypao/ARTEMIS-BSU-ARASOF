param(
    [string]$PhpBinary = 'C:\xampp\php83\php.exe',
    [string]$BindAddress = '127.0.0.1',
    [ValidateRange(1, 65535)]
    [int]$Port = 8000,
    [switch]$Check,
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$artisan = Join-Path $projectRoot 'artisan'
$logDir = Join-Path $projectRoot 'storage\logs'
$xamppBin = 'C:\xampp\mysql\bin'
$previousScanDirectory = $env:PHP_INI_SCAN_DIR
$server = $null
$publicUrl = if ($BindAddress -eq '127.0.0.1') { "http://localhost:$Port" } else { "http://$($BindAddress):$Port" }
$router = Join-Path $projectRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'

function Test-ArtemisDatabase {
    $report = & $PhpBinary $artisan artemis:health --json | Out-String | ConvertFrom-Json
    $healthy = @($report.checks | Where-Object { $_.check -eq 'Database connection' -and $_.status -eq 'pass' }).Count -eq 1 -and
        @($report.checks | Where-Object { $_.check -eq 'Database/schema' -and $_.status -eq 'fail' }).Count -eq 0
    if (-not $healthy) { return $false }

    $databaseName = & $PhpBinary -r 'require ''vendor/autoload.php''; $app = require ''bootstrap/app.php''; $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \Illuminate\Support\Facades\DB::selectOne(''SELECT DATABASE() AS name'')->name;'
    if ($LASTEXITCODE -ne 0 -or $databaseName -ne 'artemis_db') {
        throw 'The local ARTEMIS portal requires the artemis_db connection. Check DB_DATABASE and DB_URL.'
    }
    return $true
}

function Test-XamppDatabase {
    $ErrorActionPreference = 'Continue'
    & (Join-Path $xamppBin 'mysqladmin.exe') --connect-timeout=2 --protocol=tcp --host=127.0.0.1 --port=3306 --user=root ping 2>&1 | Out-Null
    return $LASTEXITCODE -eq 0
}

function Test-ArtemisHttp {
    try {
        $response = Invoke-WebRequest -UseBasicParsing -Uri "$publicUrl/login" -TimeoutSec 3
        return $response.StatusCode -eq 200 -and $response.Content -match '<title[^>]*>[^<]*ARTEMIS'
    } catch {
        return $false
    }
}

Push-Location -LiteralPath $projectRoot
try {
    foreach ($path in @($PhpBinary, $artisan, (Join-Path $projectRoot 'vendor\autoload.php'))) {
        if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
            throw "Can't start ARTEMIS. Required file is missing: $path"
        }
    }

    $uploadConfiguration = Join-Path $projectRoot 'config\php'
    $env:PHP_INI_SCAN_DIR = if ($previousScanDirectory) { "$previousScanDirectory;$uploadConfiguration" } else { $uploadConfiguration }

    if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) {
        if ($Check) { throw 'ARTEMIS configuration is missing. Run the launcher without --check to initialize it.' }
        Copy-Item -LiteralPath '.env.example' -Destination '.env'
        & $PhpBinary $artisan key:generate --force
        if ($LASTEXITCODE -ne 0) { throw 'ARTEMIS could not generate its application key.' }
    }

    if ($Check) {
        if (-not (Test-ArtemisDatabase)) { throw "ARTEMIS can't reach its database or required tables." }
        Write-Host '[READY] PHP, ARTEMIS configuration, and database verified.'
        exit 0
    }

    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
    $dbSettings = @{}
    Get-Content -LiteralPath '.env' | ForEach-Object {
        if ($_ -match '^\s*(DB_CONNECTION|DB_HOST|DB_PORT)\s*=\s*([^#]*?)\s*(?:#.*)?$') {
            $dbSettings[$Matches[1]] = $Matches[2].Trim().Trim('"', "'")
        }
    }
    foreach ($key in @('DB_CONNECTION', 'DB_HOST', 'DB_PORT')) {
        $override = [Environment]::GetEnvironmentVariable($key)
        if ($override) { $dbSettings[$key] = $override }
    }

    if ($dbSettings.DB_CONNECTION -in @('mysql', 'mariadb') -and
        $dbSettings.DB_HOST -in @('127.0.0.1', 'localhost') -and $dbSettings.DB_PORT -eq '3306') {
        $mysqlAdmin = Join-Path $xamppBin 'mysqladmin.exe'
        if ((Test-Path -LiteralPath $mysqlAdmin) -and -not (Test-XamppDatabase)) {
            if (-not (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue)) {
                $mysqlBinary = Join-Path $xamppBin 'mysqld.exe'
                $mysqlIni = Join-Path $xamppBin 'my.ini'
                if (!(Test-Path -LiteralPath $mysqlBinary) -or !(Test-Path -LiteralPath $mysqlIni)) {
                    throw 'XAMPP MySQL or its configuration is missing.'
                }
                Write-Host '[START] Starting XAMPP MySQL...'
                $mysqlStart = @{
                    FilePath = $mysqlBinary
                    ArgumentList = '--defaults-file="{0}" --standalone --console' -f $mysqlIni
                    WorkingDirectory = $xamppBin
                    WindowStyle = 'Hidden'
                    RedirectStandardOutput = Join-Path $logDir 'mysql-server.log'
                    RedirectStandardError = Join-Path $logDir 'mysql-server-error.log'
                }
                Start-Process @mysqlStart
            }
            $deadline = (Get-Date).AddSeconds(45)
            do {
                Start-Sleep -Seconds 1
                $mysqlReady = Test-XamppDatabase
            } until ($mysqlReady -or (Get-Date) -ge $deadline)
            if (-not $mysqlReady) { throw "XAMPP MySQL did not respond on port 3306. Check $logDir\mysql-server-error.log." }
        }
    }
    if (-not (Test-ArtemisDatabase)) { throw "ARTEMIS can't reach its configured database or required tables. Check MySQL and the database settings." }
    Write-Host '[READY] ARTEMIS database verified.'

    $workers = Get-CimInstance Win32_Process -Filter ("Name='{0}'" -f (Split-Path -Leaf $PhpBinary))
    foreach ($queue in @('audition-video', 'academic-grade')) {
        $worker = $workers | Where-Object {
            $_.CommandLine -like "*$artisan* queue:work $queue *" -and
                $_.CommandLine -notmatch 'artemis\.(workspace=defense|worker=local-test-auditions)'
        } | Select-Object -First 1
        if ($worker) { continue }
        $workerLog = "$queue-worker"
        $workerStart = @{
            FilePath = $PhpBinary
            ArgumentList = '"{0}" queue:work {1} --sleep=2' -f $artisan, $queue
            WorkingDirectory = $projectRoot
            WindowStyle = 'Hidden'
            PassThru = $true
            RedirectStandardOutput = Join-Path $logDir "$workerLog.log"
            RedirectStandardError = Join-Path $logDir "$workerLog-error.log"
        }
        $workerProcess = Start-Process @workerStart
        if ($workerProcess.WaitForExit(1000)) { throw "The $queue worker stopped during startup. Check $logDir\$workerLog-error.log." }
    }
    Write-Host '[READY] Audition and grade review workers available.'

    if (Test-ArtemisHttp) {
        Write-Host "[READY] ARTEMIS is already running at $publicUrl"
        if (-not $NoBrowser) { Start-Process $publicUrl }
        exit 0
    }
    if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) {
        throw "Port $Port is in use, and its ARTEMIS login page did not respond. Check the process using that port."
    }

    $serverLog = "local-$Port"
    $serverStart = @{
        FilePath = $PhpBinary
        ArgumentList = '-S {0}:{1} "{2}"' -f $BindAddress, $Port, $router
        WorkingDirectory = Join-Path $projectRoot 'public'
        WindowStyle = 'Hidden'
        PassThru = $true
        RedirectStandardOutput = Join-Path $logDir "$serverLog.log"
        RedirectStandardError = Join-Path $logDir "$serverLog-error.log"
    }
    $server = Start-Process @serverStart
    $deadline = (Get-Date).AddSeconds(25)
    do {
        if ($server.HasExited) { throw "The ARTEMIS web server stopped during startup. Check $logDir\$serverLog-error.log." }
        Start-Sleep -Milliseconds 500
        $webReady = Test-ArtemisHttp
    } until ($webReady -or (Get-Date) -ge $deadline)
    if (-not $webReady) { throw "The ARTEMIS login page did not respond. Check $logDir\$serverLog-error.log." }

    Write-Host "[READY] ARTEMIS is running at $publicUrl"
    if (-not $NoBrowser) { Start-Process $publicUrl }
    Write-Host 'Keep this window open. Press Ctrl+C to stop the web server.'
    Wait-Process -Id $server.Id -ErrorAction SilentlyContinue
} catch {
    Write-Host "[ERROR] $($_.Exception.Message)" -ForegroundColor Red
    exit 1
} finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id }
    $env:PHP_INI_SCAN_DIR = $previousScanDirectory
    Pop-Location
}
