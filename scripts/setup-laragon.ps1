# Registers this checkout with Laragon. Windows requests administrator permission
# because its hosts file is protected. Existing unrelated sites are preserved.
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$publicRoot = (Join-Path $projectRoot 'public').Replace('\', '/')
$sitePath = 'C:\laragon\etc\apache2\sites-enabled\lendly.test.conf'
$hostsPath = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'
$apachePath = 'C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin\httpd.exe'

if (-not (Test-Path -LiteralPath (Join-Path $projectRoot 'public\index.php'))) {
    throw 'The Lendly public/index.php file was not found.'
}
if (-not (Test-Path -LiteralPath $apachePath)) {
    throw 'The configured Laragon Apache installation was not found.'
}

$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = [Security.Principal.WindowsPrincipal]$identity
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    $process = Start-Process -FilePath 'powershell.exe' -Verb RunAs -WindowStyle Hidden -Wait -PassThru -ArgumentList @(
        '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', ('"' + $PSCommandPath + '"')
    )
    exit $process.ExitCode
}

$siteContent = @"
# Lendly: serve the Laravel public directory from its existing checkout.
<VirtualHost *:80>
    ServerName lendly.test
    DocumentRoot "$publicRoot"
    <Directory "$publicRoot">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
"@

$oldSite = if (Test-Path -LiteralPath $sitePath) { [IO.File]::ReadAllBytes($sitePath) } else { $null }
$oldHosts = [IO.File]::ReadAllBytes($hostsPath)
$hostsContent = [IO.File]::ReadAllText($hostsPath)
$domainEntries = @($hostsContent -split '\r?\n' | Where-Object {
    ($_ -split '#', 2)[0] -match '(?i)(?:^|\s)lendly\.test(?:\s|$)'
})
foreach ($entry in $domainEntries) {
    if ($entry -notmatch '^\s*127\.0\.0\.1\s') {
        throw 'lendly.test already has a non-loopback hosts entry. Resolve it before running setup.'
    }
}

try {
    [IO.File]::WriteAllText($sitePath, $siteContent + "`r`n", [Text.UTF8Encoding]::new($false))
    if ($domainEntries.Count -eq 0) {
        [IO.File]::AppendAllText($hostsPath, "`r`n127.0.0.1 lendly.test # Lendly Laragon`r`n", [Text.Encoding]::ASCII)
    }
    & $apachePath -t
    if ($LASTEXITCODE -ne 0) { throw 'Apache rejected the configuration.' }
}
catch {
    if ($null -eq $oldSite) {
        Remove-Item -LiteralPath $sitePath -Force
    }
    else {
        [IO.File]::WriteAllBytes($sitePath, $oldSite)
    }
    [IO.File]::WriteAllBytes($hostsPath, $oldHosts)
    throw
}

Write-Output 'Registered http://lendly.test. Start or reload Apache and MySQL in Laragon.'
