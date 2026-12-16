<#
.SYNOPSIS
Menjalankan seluruh backend SIGAP BENCANA (Laravel server, queue worker, dan Vite)
langsung di terminal saat ini.

Aplikasi Flutter dijalankan manual oleh pengguna di terminal terpisah; perintah
siap salin beserta IP LAN komputer ini ditampilkan saat startup.

.EXAMPLE
.\dev.ps1

.EXAMPLE
.\dev.ps1 -Port 8000

.EXAMPLE
.\dev.ps1 -Tunnel
#>
[CmdletBinding()]
param(
    [ValidateRange(1, 65535)]
    [int]$Port = 8000,

    [string]$ApiHost,

    [switch]$Tunnel,

    [switch]$AllowFirewall
)

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
Set-Location $root

function Write-Step {
    param([string]$Message)
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Write-Ok {
    param([string]$Message)
    Write-Host "OK  $Message" -ForegroundColor Green
}

function Write-Warn {
    param([string]$Message)
    Write-Host "!!  $Message" -ForegroundColor Yellow
}

function Get-EnvValue {
    param([string]$Name)

    $envFile = Join-Path $root '.env'
    if (-not (Test-Path $envFile)) {
        return $null
    }

    $line = Get-Content $envFile |
        Where-Object { $_ -match "^\s*$Name\s*=" } |
        Select-Object -First 1
    if (-not $line) {
        return $null
    }

    return ($line -replace "^\s*$Name\s*=\s*", '').Trim().Trim('"').Trim("'")
}

function Get-LanAddress {
    # The OS already knows which local address it would use for outbound traffic.
    try {
        $socket = [System.Net.Sockets.UdpClient]::new()
        try {
            $socket.Connect('8.8.8.8', 53)
            $address = $socket.Client.LocalEndPoint.Address
            if ($address -and -not $address.IsIPv6LinkLocal) {
                return $address.ToString()
            }
        } finally {
            $socket.Dispose()
        }
    } catch {
        # Fall through to the route-based lookup.
    }

    $route = Get-NetRoute -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue |
        Sort-Object RouteMetric |
        Select-Object -First 1
    if ($route) {
        $address = Get-NetIPAddress -AddressFamily IPv4 -InterfaceIndex $route.InterfaceIndex -ErrorAction SilentlyContinue |
            Where-Object { $_.IPAddress -notlike '169.254.*' -and $_.IPAddress -ne '127.0.0.1' } |
            Select-Object -First 1
        if ($address) {
            return $address.IPAddress
        }
    }

    $fallback = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Where-Object {
            $_.IPAddress -notlike '127.*' -and
            $_.IPAddress -notlike '169.254.*' -and
            $_.InterfaceAlias -notmatch 'vEthernet|VMware|VirtualBox|Loopback|Bluetooth'
        } |
        Select-Object -First 1
    if ($fallback) {
        return $fallback.IPAddress
    }

    return $null
}

if ($AllowFirewall) {
    Write-Step "Membuka Windows Firewall untuk TCP $Port dan UDP 45454 (Private & Public)..."
    $fwCmd = @(
        "netsh advfirewall firewall delete rule name=`"SIGAP BENCANA API TCP $Port`" | Out-Null",
        "netsh advfirewall firewall add rule name=`"SIGAP BENCANA API TCP $Port`" dir=in action=allow protocol=TCP localport=$Port profile=any | Out-Null",
        "netsh advfirewall firewall delete rule name=`"SIGAP BENCANA Beacon UDP 45454`" | Out-Null",
        "netsh advfirewall firewall add rule name=`"SIGAP BENCANA Beacon UDP 45454`" dir=in action=allow protocol=UDP localport=45454 profile=any | Out-Null"
    ) -join '; '
    Start-Process powershell -Verb RunAs -Wait -ArgumentList @('-NoProfile', '-Command', $fwCmd)
    Write-Ok "Aturan Windows Firewall berhasil ditambahkan untuk TCP :$Port dan UDP :45454."
}

# Prasyarat ---------------------------------------------------------------
Write-Step 'Memeriksa prasyarat'

foreach ($tool in @('php', 'npm')) {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) {
        throw "$tool tidak ditemukan di PATH."
    }
}

if (-not (Test-Path (Join-Path $root 'vendor'))) {
    throw 'Folder vendor belum ada. Jalankan: composer install'
}
if (-not (Test-Path (Join-Path $root 'node_modules'))) {
    throw 'Folder node_modules belum ada. Jalankan: npm install'
}
if (-not (Test-Path (Join-Path $root '.env'))) {
    Write-Warn '.env tidak ditemukan. Salin dari .env.example lalu isi koneksi database.'
}

if ((Get-EnvValue 'DB_CONNECTION') -eq 'mysql') {
    $dbPort = (Get-EnvValue 'DB_PORT')
    if (-not $dbPort) {
        $dbPort = 3306
    }

    $dbReady = $false
    try {
        $client = [System.Net.Sockets.TcpClient]::new()
        $dbReady = $client.ConnectAsync('127.0.0.1', [int]$dbPort).Wait(700)
        $client.Dispose()
    } catch {
        $dbReady = $false
    }
    if (-not $dbReady) {
        Write-Warn "MySQL (port $dbPort) belum merespons. Buka Laragon lalu Start All."
    }
}

# Alamat LAN --------------------------------------------------------------
if (-not $ApiHost) {
    $ApiHost = Get-LanAddress
}

if (-not $ApiHost) {
    $ApiHost = '127.0.0.1'
    Write-Warn 'IP LAN tidak terdeteksi. Memakai 127.0.0.1; perangkat fisik tidak akan bisa terhubung.'
}

# Cek profil jaringan Windows (Public sering memblokir koneksi masuk dari HP)
$wifiProfile = Get-NetConnectionProfile -ErrorAction SilentlyContinue |
    Where-Object { $_.NetworkCategory -eq 'Public' } |
    Select-Object -First 1
if ($wifiProfile -and -not $AllowFirewall) {
    Write-Warn "Wi-Fi '$($wifiProfile.Name)' berstatus PUBLIC di Windows Firewall."
    Write-Warn "Windows biasanya memblokir koneksi HP ke port $Port & UDP 45454 di jaringan Public!"
    Write-Warn "Jalankan sekali saja: .\dev.ps1 -AllowFirewall  (klik Yes di popup UAC)"
}

# Port --------------------------------------------------------------------
$inUse = $null
try {
    $inUse = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction Stop |
        Select-Object -First 1
} catch {
    $inUse = $null
}
if ($inUse) {
    $owner = (Get-Process -Id $inUse.OwningProcess -ErrorAction SilentlyContinue).ProcessName
    throw "Port $Port sudah dipakai $owner (PID $($inUse.OwningProcess), $($inUse.LocalAddress)). Hentikan proses itu dulu."
}

# Ringkasan ---------------------------------------------------------------
$apiUrl = "http://$($ApiHost):$Port/api"

$ngrok = $null
if ($Tunnel) {
    $ngrokCmd = Get-Command ngrok -ErrorAction SilentlyContinue
    if ($ngrokCmd) {
        $ngrok = $ngrokCmd.Source
    } elseif (Test-Path 'C:\laragon\bin\ngrok\ngrok.exe') {
        $ngrok = 'C:\laragon\bin\ngrok\ngrok.exe'
    } else {
        throw 'ngrok tidak ditemukan di PATH maupun C:\laragon\bin\ngrok\ngrok.exe.'
    }
}

Write-Host ''
Write-Ok "Web        : http://localhost:$Port"
Write-Ok "API (Wi-Fi): $apiUrl"
if ($Tunnel) {
    Write-Ok 'Tunnel     : Aktif via ngrok (lihat URL HTTPS di http://127.0.0.1:4040)'
    Write-Ok 'HP (4G/5G) : Masukkan URL HTTPS ngrok di menu "Atur Server API" pada aplikasi'
} else {
    Write-Ok 'HP (Wi-Fi) : Otomatis tersambung (auto-discovery UDP :45454 aktif)'
}
Write-Ok "Flutter    : cd mobile; flutter run --dart-define=API_BASE_URL=$apiUrl"
Write-Host ''

# Stack Laravel langsung di terminal ini ----------------------------------
$npx = (Get-Command npx.cmd -ErrorAction SilentlyContinue).Source
if (-not $npx) {
    throw 'npx tidak ditemukan. Pastikan Node.js terpasang.'
}

Write-Step 'Menjalankan Laravel server, queue worker, Vite, dan LAN auto-discovery di terminal ini (Ctrl+C untuk berhenti).'
Write-Host '    Izinkan akses firewall untuk php.exe & node.exe saat diminta (sekali saja).' -ForegroundColor DarkGray
Write-Host ''

if ($Tunnel) {
    & $npx concurrently --kill-others --names=server,queue,vite,beacon,tunnel --prefix-colors=blue,green,magenta,cyan,yellow `
        "php artisan serve --host=0.0.0.0 --port=$Port" `
        'php artisan queue:listen --tries=1 --timeout=0' `
        'npm run dev' `
        "node scripts/lan-beacon.mjs $apiUrl" `
        "`"$ngrok`" http $Port"
} else {
    & $npx concurrently --kill-others --names=server,queue,vite,beacon --prefix-colors=blue,green,magenta,cyan `
        "php artisan serve --host=0.0.0.0 --port=$Port" `
        'php artisan queue:listen --tries=1 --timeout=0' `
        'npm run dev' `
        "node scripts/lan-beacon.mjs $apiUrl"
}

exit $LASTEXITCODE
