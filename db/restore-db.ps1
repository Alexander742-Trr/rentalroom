$ErrorActionPreference = "Stop"

param(
    [Parameter(Mandatory = $true)]
    [string]$FilePath
)

if (!(Test-Path $FilePath)) {
    throw "SQL file not found: $FilePath"
}

$mysql = "H:\xampp\mysql\bin\mysql.exe"
$dbName = $env:DB_NAME
if ([string]::IsNullOrWhiteSpace($dbName)) { $dbName = "roomrental" }
$dbUser = $env:DB_USER
if ([string]::IsNullOrWhiteSpace($dbUser)) { $dbUser = "root" }
$dbPass = $env:DB_PASS

if ([string]::IsNullOrWhiteSpace($dbPass)) {
    Get-Content $FilePath | & $mysql -u$dbUser $dbName
} else {
    Get-Content $FilePath | & $mysql -u$dbUser -p$dbPass $dbName
}

Write-Host "Restore completed from: $FilePath"
