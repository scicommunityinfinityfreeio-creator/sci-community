# SCI Community - upload the app to InfinityFree (sciconnect.free.nf)
# Asks for the hosting account password once (it is the same for FTP and MySQL),
# writes config.php for the host, uploads every file to htdocs over FTP, and opens the setup page.
# The password is only used on this laptop and inside config.php on the host; it is never saved here.

$ErrorActionPreference = 'Stop'
$Here    = Split-Path -Parent $MyInvocation.MyCommand.Path
$App     = Join-Path (Split-Path -Parent $Here) 'scicommunity'
$FtpHost = 'ftpupload.net'
$User    = 'if0_43592448'
$Site    = 'https://sciconnect.free.nf'
$Remote  = '/htdocs'

Write-Host 'SCI Community - upload to InfinityFree' -ForegroundColor Cyan
Write-Host "Account: $User   Site: $Site"
$secure = Read-Host 'Paste the hosting account password (InfinityFree > Account > Show password), then press Enter' -AsSecureString
$Pass = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))
if (-not $Pass) { Write-Host 'No password entered.' -ForegroundColor Red; return }
$cred = New-Object System.Net.NetworkCredential($User, $Pass)

function Invoke-Ftp($path, $method, [byte[]]$data = $null) {
    $req = [System.Net.FtpWebRequest]::Create("ftp://$FtpHost$path")
    $req.Credentials = $cred
    $req.Method = $method
    $req.UsePassive = $true
    $req.UseBinary = $true
    $req.KeepAlive = $true
    $req.Timeout = 60000
    if ($data) {
        $req.ContentLength = $data.Length
        $s = $req.GetRequestStream(); $s.Write($data, 0, $data.Length); $s.Close()
    }
    $res = $req.GetResponse(); $res.Close()
}

function Ensure-Dir($path) {
    try { Invoke-Ftp $path ([System.Net.WebRequestMethods+Ftp]::MakeDirectory) } catch { }   # already there is fine
}

# config.php for the host (the PHP string is single-quoted, so escape ' and \)
$escaped = $Pass.Replace('\', '\\').Replace("'", "\'")
$config = @"
<?php
// Online copy on InfinityFree (written by upload-to-infinityfree.ps1). Everything else is the same as on XAMPP.
const DB_HOST = 'sql303.infinityfree.com';
const DB_PORT = 3306;
const DB_NAME = 'if0_43592448_scicommunity';
const DB_USER = 'if0_43592448';
const DB_PASS = '$escaped';
const APP_NAME = 'SCI Community';
const FORCE_HTTPS = false;
"@

try {
    Invoke-Ftp "$Remote/" ([System.Net.WebRequestMethods+Ftp]::ListDirectory)
} catch {
    Write-Host 'Could not sign in to FTP. Check the password and try again.' -ForegroundColor Red
    Write-Host $_.Exception.Message
    return
}
Write-Host '[OK] Signed in to FTP' -ForegroundColor Green

$files = Get-ChildItem $App -Recurse -File | Where-Object { $_.Name -ne 'config.php' }
$dirs  = Get-ChildItem $App -Recurse -Directory | Sort-Object { $_.FullName.Length }
foreach ($d in $dirs) { Ensure-Dir ($Remote + '/' + $d.FullName.Substring($App.Length + 1).Replace('\', '/')) }

$i = 0
foreach ($f in $files) {
    $i++
    $rel = $f.FullName.Substring($App.Length + 1).Replace('\', '/')
    Write-Progress -Activity 'Uploading SCI Community' -Status $rel -PercentComplete ($i * 100 / $files.Count)
    Invoke-Ftp "$Remote/$rel" ([System.Net.WebRequestMethods+Ftp]::UploadFile) ([IO.File]::ReadAllBytes($f.FullName))
}
Invoke-Ftp "$Remote/install.php" ([System.Net.WebRequestMethods+Ftp]::UploadFile) ([IO.File]::ReadAllBytes((Join-Path $Here 'install.php')))
Invoke-Ftp "$Remote/config.php" ([System.Net.WebRequestMethods+Ftp]::UploadFile) ([Text.Encoding]::UTF8.GetBytes($config))
try { Invoke-Ftp "$Remote/index2.html" ([System.Net.WebRequestMethods+Ftp]::DeleteFile) } catch { }   # InfinityFree's placeholder page
Write-Progress -Activity 'Uploading SCI Community' -Completed
Write-Host "[OK] Uploaded $($files.Count + 2) files" -ForegroundColor Green

$Pass = $null; $escaped = $null; $config = $null
Write-Host ''
Write-Host "Opening $Site/install.php to create the tables..." -ForegroundColor Cyan
Start-Process "$Site/install.php"
