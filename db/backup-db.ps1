$ErrorActionPreference = "Stop"

$mysqlDump = "H:\xampp\mysql\bin\mysqldump.exe"
$dbName = $env:DB_NAME
if ([string]::IsNullOrWhiteSpace($dbName)) { $dbName = "roomrental" }
$dbUser = $env:DB_USER
if ([string]::IsNullOrWhiteSpace($dbUser)) { $dbUser = "root" }
$dbPass = $env:DB_PASS

$backupDir = Join-Path $PSScriptRoot "backups"
if (!(Test-Path $backupDir)) {
    New-Item -ItemType Directory -Path $backupDir | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$outFile = Join-Path $backupDir "$dbName`_$timestamp.sql"

if ([string]::IsNullOrWhiteSpace($dbPass)) {
    & $mysqlDump -u$dbUser $dbName --routines --triggers --single-transaction | Out-File -Encoding utf8 $outFile
} else {
    & $mysqlDump -u$dbUser -p$dbPass $dbName --routines --triggers --single-transaction | Out-File -Encoding utf8 $outFile
}

Write-Host "Backup created: $outFile"
