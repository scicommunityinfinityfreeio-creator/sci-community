# SCI Community - setup on XAMPP (run by setup-on-xampp.bat)
# Copies the app into htdocs, makes sure MySQL can start (moves it off a blocked port 3306),
# creates the database and opens the app. Safe to run again: config.php and data are kept.

# 'Continue' on purpose: in Windows PowerShell 5.1 any error text printed by mysql.exe would
# otherwise stop the whole script. Every step below checks its own result instead.
$ErrorActionPreference = 'Continue'
$Here = Split-Path -Parent $MyInvocation.MyCommand.Path

function Say($text, $color = 'Gray') { Write-Host $text -ForegroundColor $color }
function Ok($text)   { Say "[OK] $text" 'Green' }
function Bad($text)  { Say "[X]  $text" 'Red' }
function Todo($text) { Say ">>   $text" 'Yellow' }

function Get-MySqlPort($xampp) {
    $ini = Join-Path $xampp 'mysql\bin\my.ini'
    $inMysqld = $false
    foreach ($line in Get-Content $ini) {
        if ($line -match '^\s*\[(.+)\]') { $inMysqld = ($Matches[1] -eq 'mysqld') }
        elseif ($inMysqld -and $line -match '^\s*port\s*=\s*(\d+)') { return [int]$Matches[1] }
    }
    return 3306
}

function Invoke-MySql($xampp, $port, [string]$database = '', [string]$sqlFile = '', [string]$query = '') {
    # Runs XAMPP's mysql.exe through cmd so its error text can never stop this script.
    # Returns the exit code (0 = worked).
    $mysql = Join-Path $xampp 'mysql\bin\mysql.exe'
    $opts = "-u root --protocol=TCP -h localhost -P $port"
    if ($database) { $opts += " $database" }
    if ($query) { $line = "`"$mysql`" $opts -e `"$query`"" }
    else        { $line = "`"$mysql`" $opts < `"$sqlFile`"" }
    $out = cmd /c "$line 2>&1"
    $script:LastMySqlOutput = ($out | Out-String).Trim()
    return $LASTEXITCODE
}

function Test-MySql($xampp, $port) {
    # Must reach XAMPP's own MariaDB as root with no password. Another MySQL on the same
    # port (e.g. a separate MySQL 8 install) answers with an error, so it counts as "not reachable".
    return ((Invoke-MySql $xampp $port -query 'SELECT 1') -eq 0)
}

function Get-ExcludedRanges {
    $ranges = @()
    foreach ($line in (cmd /c "netsh interface ipv4 show excludedportrange protocol=tcp 2>&1")) {
        if ($line -match '^\s*(\d+)\s+(\d+)') { $ranges += ,@([int]$Matches[1], [int]$Matches[2]) }
    }
    return $ranges
}

function Test-PortBlocked($port, $ranges) {
    foreach ($r in $ranges) { if ($port -ge $r[0] -and $port -le $r[1]) { return $true } }
    $listen = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
    return [bool]$listen
}

function Find-FreePort($ranges) {
    foreach ($p in 3307, 3308, 3310, 3316, 3326, 13306, 23306, 33306) {
        if (-not (Test-PortBlocked $p $ranges)) { return $p }
    }
    return $null
}

function Set-XamppMySqlPort($xampp, $newPort) {
    # my.ini: every "port=" line (client and server sections)
    $ini = Join-Path $xampp 'mysql\bin\my.ini'
    $c = Get-Content -Raw $ini
    $c = [regex]::Replace($c, '(?m)^(\s*port\s*=\s*)\d+', "`${1}$newPort")
    Set-Content -NoNewline -Encoding ASCII $ini $c
    # XAMPP Control Panel: the port it checks for MySQL
    $cp = Join-Path $xampp 'xampp-control.ini'
    if (Test-Path $cp) {
        $c = Get-Content -Raw $cp
        if ($c -match '(?m)^MySQL=\d+') { $c = [regex]::Replace($c, '(?m)^MySQL=\d+', "MySQL=$newPort") }
        else { $c = $c.TrimEnd() + "`r`n[ServicePorts]`r`nMySQL=$newPort`r`n" }
        Set-Content -NoNewline -Encoding ASCII $cp $c
    }
    # phpMyAdmin: connect on the same port
    $pma = Join-Path $xampp 'phpMyAdmin\config.inc.php'
    if (Test-Path $pma) {
        $c = Get-Content -Raw $pma
        if ($c -match "\['port'\]") {
            $c = [regex]::Replace($c, "(\['port'\]\s*=\s*)'?\d*'?", "`${1}'$newPort'")
        } else {
            $c = [regex]::Replace($c, "(?m)^(.*\['host'\]\s*=.*;)\s*$", "`${1}`r`n`$cfg['Servers'][`$i]['port'] = '$newPort';", 1)
        }
        Set-Content -NoNewline -Encoding ASCII $pma $c
    }
}

function Set-ConfigPort($configFile, $port) {
    $c = Get-Content -Raw $configFile
    if ($c -match 'const DB_PORT') { $c = [regex]::Replace($c, 'const DB_PORT = \d+;', "const DB_PORT = $port;") }
    else { $c = [regex]::Replace($c, "(const DB_HOST = [^;]+;)", "`${1}`r`nconst DB_PORT = $port;", 1) }
    Set-Content -NoNewline -Encoding UTF8 $configFile $c
}

if ($env:CC_SETUP_TEST) { return }   # lets the functions be tested without running the setup

# ------------------------------------------------------------------ main
Say '================================================' 'Cyan'
Say '  SCI Community - setup on XAMPP (ICT907 Capstone)' 'Cyan'
Say '================================================' 'Cyan'
Say ''

# 1. Find XAMPP and the app folder
$xampp = @('C:\xampp', 'D:\xampp', 'E:\xampp') | Where-Object { Test-Path (Join-Path $_ 'mysql\bin\mysql.exe') } | Select-Object -First 1
while (-not $xampp) {
    $typed = Read-Host 'Where is XAMPP installed? Type the folder, e.g. F:\xampp'
    if ($typed -and (Test-Path (Join-Path $typed 'mysql\bin\mysql.exe'))) { $xampp = $typed } else { Bad 'XAMPP is not in that folder.' }
}
Ok "XAMPP found in $xampp"
$src = Join-Path $Here 'scicommunity'
if (-not (Test-Path (Join-Path $src 'index.php'))) { Bad 'The scicommunity folder must be next to this file. Extract the whole zip first.'; return }

# 2. Make sure XAMPP's MySQL is running (fix a blocked port automatically)
$port = Get-MySqlPort $xampp
$tries = 0
while (-not (Test-MySql $xampp $port)) {
    $tries++
    if ($tries -gt 4) {
        Bad 'MySQL still does not answer. Send a photo of this window to Harjinder.'
        if ($script:LastMySqlOutput) { Say "     Last message: $script:LastMySqlOutput" }
        return
    }
    $ranges = Get-ExcludedRanges
    if (Test-PortBlocked $port $ranges) {
        $new = Find-FreePort $ranges
        if (-not $new) { Bad "Port $port is blocked and no free port was found."; return }
        Set-XamppMySqlPort $xampp $new
        Ok "Port $port is already used by another program on this laptop, so XAMPP's MySQL now uses port $new."
        $port = $new
        Todo 'Now CLOSE the XAMPP Control Panel, open it again, and click Start next to MySQL.'
    } else {
        Todo 'MySQL is not running. In the XAMPP Control Panel click Start next to Apache and MySQL.'
    }
    Read-Host '     When MySQL is green, press Enter here' | Out-Null
}
Ok "MySQL is running on port $port"

# 3. Copy the app into htdocs (keeps an existing config.php)
$dst = Join-Path $xampp 'htdocs\scicommunity'
robocopy $src $dst /E /XF config.php /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { Bad "Could not copy the files into $dst"; return }
$config = Join-Path $dst 'config.php'
if (-not (Test-Path $config)) { Copy-Item (Join-Path $dst 'config.sample.php') $config }
Set-ConfigPort $config $port
# The product name is SCI Community (Dr Howard, Week 5); older config files may still have the trial name
$cfgText = Get-Content -Raw $config
if ($cfgText -match "const APP_NAME = 'CrossCircle';") {
    Set-Content -NoNewline -Encoding UTF8 $config ($cfgText -replace "const APP_NAME = 'CrossCircle';", "const APP_NAME = 'SCI Community';")
}
Ok "App copied to $dst"

# 4. Create the database and tables (existing data is kept)
$sqlDir = Join-Path $src 'sql'
if ((Invoke-MySql $xampp $port -sqlFile (Join-Path $sqlDir '00_create_database.sql')) -ne 0) {
    Bad "Could not create the database. $script:LastMySqlOutput"; return
}
foreach ($f in Get-ChildItem $sqlDir -Filter *.sql | Where-Object Name -ne '00_create_database.sql' | Sort-Object Name) {
    if ((Invoke-MySql $xampp $port -database 'scicommunity' -sqlFile $f.FullName) -ne 0) {
        Bad "Database script $($f.Name) failed. $script:LastMySqlOutput"; return
    }
    Ok "Ran $($f.Name)"
}
Ok 'Database scicommunity is ready'

Say ''
Say 'All done. Opening http://localhost/scicommunity/ ...' 'Cyan'
Say 'The SCI Community welcome page should open. Team status page: http://localhost/scicommunity/status.php' 'Cyan'
Start-Process 'http://localhost/scicommunity/'
