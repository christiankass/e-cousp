<#
.SYNOPSIS
  Installe e-COUSP RDC (Moodle 4.5 + plugins e-COUSP) directement sur Windows Server,
  à côté des applications déjà présentes, sans Docker.

.DESCRIPTION
  À lancer dans PowerShell ouvert « en tant qu'administrateur » :
    powershell -ExecutionPolicy Bypass -File C:\install-ecousp.ps1

  Tout est installé dans C:\ecousp (modifiable avec -Root) :
    php\        PHP 8.3 (NTS x64) pour IIS (FastCGI)
    pgsql\      PostgreSQL 16, service Windows « ecousp-postgresql », écoute sur localhost seulement
    moodle\     code Moodle 4.5 + plugins e-COUSP (dossier du site IIS « e-COUSP »)
    moodledata\ fichiers déposés par les utilisateurs
    src\        copie du dépôt GitHub (clé de déploiement en lecture seule)
    backups\    sauvegardes nocturnes
    secrets\    mots de passe générés sur place (lisibles par les administrateurs seulement)

  Rien n'est modifié dans les autres sites IIS ni dans les autres bases de données.
  Le script peut être relancé : il garde la base, les mots de passe et les fichiers existants.

.PARAMETER Domain
  Nom de domaine du site (ex. formation.mondomaine.org), déjà pointé vers ce serveur.
  Donne un certificat HTTPS Let's Encrypt (win-acme). Vide : accès par l'adresse IP et un port.
.PARAMETER HttpPort
  Port HTTP du site. Par défaut 80 avec un domaine, 8085 sans domaine.
#>
[CmdletBinding()]
param(
    [string]$Domain = '',
    [int]$HttpPort = 0,
    [string]$AdminEmail = '',
    [string]$SmtpUser = '',
    [string]$Root = 'C:\ecousp',
    [string]$SourceDir = '',
    [string]$Branch = 'main',
    [string]$Repo = 'git@github.com:christiankass/e-cousp.git',
    [string]$PublicHost = '',
    [switch]$NonInteractive
)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Step([string]$msg) { Write-Host ''; Write-Host "==> $msg" -ForegroundColor Cyan }
function Info([string]$msg) { Write-Host "    $msg" }
function Fail([string]$msg) { Write-Host "Erreur : $msg" -ForegroundColor Red; exit 1 }

function Invoke-Native {
    # Lance un programme et arrête le script s'il échoue.
    # Sous Windows PowerShell 5.1, un simple avertissement écrit sur stderr (git, ssh...)
    # devient une erreur fatale avec ErrorActionPreference=Stop : seul le code de sortie compte.
    param([string]$File, [string[]]$Arguments, [int[]]$OkCodes = @(0))
    $eap = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try { & $File @Arguments; $code = $LASTEXITCODE } finally { $ErrorActionPreference = $eap }
    if ($OkCodes -notcontains $code) { Fail "$File a échoué (code $code)." }
}

function Get-File([string]$Url, [string]$OutFile) {
    Info "Téléchargement : $Url"
    for ($i = 1; $i -le 3; $i++) {
        try { Invoke-WebRequest -UseBasicParsing -Uri $Url -OutFile $OutFile; return }
        catch { if ($i -eq 3) { throw } ; Start-Sleep -Seconds (5 * $i) }
    }
}

function Test-Url([string]$Url) {
    try { $r = Invoke-WebRequest -UseBasicParsing -Method Head -Uri $Url; return ($r.StatusCode -eq 200) }
    catch { return $false }
}

function New-Password([int]$Bytes = 24) {
    $b = New-Object byte[] $Bytes
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b)
    return (($b | ForEach-Object { $_.ToString('x2') }) -join '')
}

function Test-PortFree([int]$Port) {
    return -not (Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue)
}

function Write-Utf8NoBom([string]$Path, [string]$Text) {
    [IO.File]::WriteAllText($Path, $Text, (New-Object Text.UTF8Encoding($false)))
}

function Protect-Secret([string]$Path) {
    # Administrateurs et SYSTEM seulement.
    Invoke-Native icacls.exe @($Path, '/inheritance:r', '/grant:r', '*S-1-5-32-544:(OI)(CI)F', '/grant:r', '*S-1-5-18:(OI)(CI)F') | Out-Null
}

# ---------------------------------------------------------------------------
$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Fail "ouvrir PowerShell avec « Exécuter en tant qu'administrateur »."
}

$Php = Join-Path $Root 'php'
$PgHome = Join-Path $Root 'pgsql'
$PgData = Join-Path $Root 'pgdata'
$MoodleDir = Join-Path $Root 'moodle'
$DataDir = Join-Path $Root 'moodledata'
$LangDir = Join-Path $Root 'langpacks'
$TmpDir = Join-Path $Root 'tmp'
$LogDir = Join-Path $Root 'logs'
$Secrets = Join-Path $Root 'secrets'
$Downloads = Join-Path $Root 'downloads'
$SettingsFile = Join-Path $Secrets 'ecousp.json'
$SiteName = 'e-COUSP'
$PoolName = 'ecousp'
$PgService = 'ecousp-postgresql'

foreach ($d in @($Root, $Downloads, $TmpDir, $Secrets, $LangDir, $LogDir)) { New-Item -ItemType Directory -Force -Path $d | Out-Null }
Protect-Secret $Secrets

# ---------------------------------------------------------------------------
# Réglages : repris de l'installation précédente, sinon demandés.
$settings = $null
if (Test-Path $SettingsFile) {
    $settings = Get-Content -Raw -Encoding UTF8 $SettingsFile | ConvertFrom-Json
    Info "Installation existante trouvée : réglages conservés ($SettingsFile)."
    # Relance avec -Domain : passage de l'adresse IP à un (sous-)domaine, avec HTTPS.
    $Domain = ($Domain.Trim().ToLower() -replace '^https?://', '') -replace '/.*$', ''
    if ($Domain -and $Domain -ne $settings.domain) {
        Info "Nouveau domaine : $Domain (l'ancienne adresse reste active)."
        $settings.domain = $Domain
        $settings.https = $false
        if ($HttpPort -eq 0) { $HttpPort = 80 }
        $settings.httpPort = $HttpPort
        Write-Utf8NoBom $SettingsFile ($settings | ConvertTo-Json)
    }
    # Relance avec -SmtpUser : branchement des e-mails après coup.
    if ($SmtpUser -and $SmtpUser -ne $settings.smtpUser -and -not $NonInteractive) {
        $sec = Read-Host "Mot de passe d'application Gmail de $SmtpUser (16 lettres, rien ne s'affiche)" -AsSecureString
        $p = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec))
        $settings.smtpUser = $SmtpUser
        $settings.smtpPassword = $p -replace '\s', ''
        Write-Utf8NoBom $SettingsFile ($settings | ConvertTo-Json)
    }
} else {
    if (-not $NonInteractive) {
        Write-Host ''
        Write-Host "Installation d'e-COUSP RDC sur ce serveur Windows." -ForegroundColor Cyan
        if (-not $Domain) { $Domain = Read-Host "1. Nom de domaine (ex. formation.mondomaine.org), vide pour utiliser l'adresse IP" }
        while ($AdminEmail -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$') { $AdminEmail = Read-Host "2. Adresse e-mail de l'administrateur" }
        if (-not $SmtpUser) { $SmtpUser = Read-Host "3. Adresse Gmail d'envoi des e-mails (vide pour plus tard)" }
    }
    if ($AdminEmail -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$') { Fail 'adresse e-mail de l''administrateur manquante (-AdminEmail).' }
    $Domain = ($Domain.Trim().ToLower() -replace '^https?://', '') -replace '/.*$', ''

    $smtpPass = ''
    if ($SmtpUser -and -not $NonInteractive) {
        $sec = Read-Host '   Mot de passe d''application Gmail (16 lettres, rien ne s''affiche)' -AsSecureString
        $smtpPass = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec))
        $smtpPass = $smtpPass -replace '\s', ''
    }

    if ($HttpPort -eq 0) {
        if ($Domain) { $HttpPort = 80 } else { $HttpPort = 8085 }
    }
    $pgPort = 5433
    while (-not (Test-PortFree $pgPort)) { $pgPort++ }

    if (-not $PublicHost) {
        if ($Domain) { $PublicHost = $Domain } else {
            $ip = Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notmatch '^(127\.|169\.254\.)' -and $_.PrefixOrigin -ne 'WellKnown' } |
                Sort-Object { $_.IPAddress -match '^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)' } | Select-Object -First 1
            $PublicHost = $ip.IPAddress
        }
    }

    $settings = [ordered]@{
        domain = $Domain; httpPort = $HttpPort; publicHost = $PublicHost; https = $false
        adminEmail = $AdminEmail; pgPort = $pgPort
        dbPassword = (New-Password 24)
        adminPassword = ('Ec-' + (New-Password 5) + '-K' + (New-Password 4) + '7')
        smtpUser = $SmtpUser; smtpPassword = $smtpPass
    }
    $settings = [pscustomobject]$settings
    Write-Utf8NoBom $SettingsFile ($settings | ConvertTo-Json)
}

if ($settings.domain -and $settings.httpPort -eq 80) {
    $wwwHttp = "http://$($settings.domain)"
} elseif ($settings.httpPort -eq 80) {
    $wwwHttp = "http://$($settings.publicHost)"
} else {
    $wwwHttp = "http://$($settings.publicHost):$($settings.httpPort)"
}

# ---------------------------------------------------------------------------
Step 'Rôle IIS avec FastCGI (les sites existants ne sont pas modifiés)'
$features = @('Web-Server', 'Web-CGI', 'Web-Default-Doc', 'Web-Static-Content', 'Web-Http-Errors', 'Web-Http-Logging',
    'Web-Stat-Compression', 'Web-Dyn-Compression', 'Web-Filtering', 'Web-Mgmt-Console')
$missing = $features | Where-Object { -not (Get-WindowsFeature $_).Installed }
if ($missing) { Install-WindowsFeature -Name $missing | Out-Null }
Import-Module WebAdministration
$appcmd = Join-Path $env:windir 'System32\inetsrv\appcmd.exe'

Step 'Visual C++ Redistributable (requis par PHP et PostgreSQL)'
$vc = Join-Path $Downloads 'vc_redist.x64.exe'
if (-not (Test-Path $vc)) { Get-File 'https://aka.ms/vs/17/release/vc_redist.x64.exe' $vc }
$p = Start-Process -FilePath $vc -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
if (@(0, 1638, 3010) -notcontains $p.ExitCode) { Fail "Visual C++ Redistributable : code $($p.ExitCode)." }

# ---------------------------------------------------------------------------
Step 'PHP 8.3'
if (-not (Test-Path (Join-Path $Php 'php-cgi.exe'))) {
    $rel = Invoke-RestMethod -UseBasicParsing 'https://windows.php.net/downloads/releases/releases.json'
    $zipPath = $rel.'8.3'.'nts-vs16-x64'.zip.path
    if (-not $zipPath) { Fail 'version PHP 8.3 introuvable sur windows.php.net.' }
    $zip = Join-Path $Downloads $zipPath
    Get-File "https://windows.php.net/downloads/releases/$zipPath" $zip
    New-Item -ItemType Directory -Force -Path $Php | Out-Null
    Expand-Archive -Path $zip -DestinationPath $Php -Force
}
Info (& (Join-Path $Php 'php.exe') -r 'echo PHP_VERSION;')

$cacert = Join-Path $Php 'cacert.pem'
if (-not (Test-Path $cacert)) { Get-File 'https://curl.se/ca/cacert.pem' $cacert }

$ini = Get-Content -Raw (Join-Path $Php 'php.ini-production')
$ini += @"

; ---- e-COUSP (généré par install-ecousp.ps1) ----
extension_dir = "$Php\ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_pgsql
extension=pgsql
extension=soap
extension=sodium
extension=zip
extension=exif
zend_extension=opcache
max_input_vars = 5000
memory_limit = 512M
upload_max_filesize = 512M
post_max_size = 512M
max_execution_time = 300
date.timezone = Africa/Kinshasa
upload_tmp_dir = "$TmpDir"
session.save_path = "$TmpDir"
sys_temp_dir = "$TmpDir"
curl.cainfo = "$cacert"
openssl.cafile = "$cacert"
cgi.force_redirect = 0
cgi.fix_pathinfo = 1
fastcgi.impersonate = 1
fastcgi.logging = 0
opcache.enable = 1
opcache.memory_consumption = 256
opcache.max_accelerated_files = 20000
opcache.revalidate_freq = 60
session.cookie_httponly = 1
expose_php = Off
display_errors = Off
log_errors = On
error_log = "$LogDir\php-errors.log"
"@
Write-Utf8NoBom (Join-Path $Php 'php.ini') $ini
$PhpExe = Join-Path $Php 'php.exe'
$mods = & $PhpExe -m
foreach ($m in @('pgsql', 'intl', 'gd', 'zip', 'soap', 'sodium', 'mbstring', 'openssl', 'curl')) {
    if ($mods -notcontains $m) { Fail "extension PHP $m non chargée." }
}

# ---------------------------------------------------------------------------
Step "PostgreSQL 16 (service $PgService, port $($settings.pgPort), localhost seulement)"
$PgBin = Join-Path $PgHome 'bin'
if (-not (Test-Path (Join-Path $PgBin 'pg_ctl.exe'))) {
    $pgUrl = $null
    foreach ($minor in 25..8) {
        $u = "https://get.enterprisedb.com/postgresql/postgresql-16.$minor-1-windows-x64-binaries.zip"
        if (Test-Url $u) { $pgUrl = $u; break }
    }
    if (-not $pgUrl) { Fail 'archive PostgreSQL 16 introuvable sur get.enterprisedb.com.' }
    $zip = Join-Path $Downloads 'postgresql16.zip'
    Get-File $pgUrl $zip
    Invoke-Native tar.exe @('-xf', $zip, '-C', $Root)          # crée $Root\pgsql
    # Outils graphiques et documentation inutiles sur le serveur.
    foreach ($x in @('pgAdmin 4', 'doc', 'StackBuilder', 'symbols')) {
        $px = Join-Path $PgHome $x
        if (Test-Path $px) { Remove-Item -Recurse -Force $px }
    }
}
$env:PGPASSWORD = $settings.dbPassword
if (-not (Test-Path (Join-Path $PgData 'PG_VERSION'))) {
    # initdb abandonne les droits d'administrateur : le fichier ne peut pas être dans secrets\.
    $pw = Join-Path $TmpDir 'pg-init.txt'
    Write-Utf8NoBom $pw $settings.dbPassword
    Invoke-Native (Join-Path $PgBin 'initdb.exe') @('-D', $PgData, '-U', 'postgres', '-A', 'scram-sha-256', "--pwfile=$pw", '-E', 'UTF8', '--no-locale')
    Remove-Item $pw
    $conf = Join-Path $PgData 'postgresql.conf'
    Add-Content -Path $conf -Value "`nport = $($settings.pgPort)`nlisten_addresses = 'localhost'`nshared_buffers = 512MB`n"
    Invoke-Native icacls.exe @($PgData, '/grant', '*S-1-5-20:(OI)(CI)F') | Out-Null   # NetworkService
}
if (-not (Get-Service $PgService -ErrorAction SilentlyContinue)) {
    Invoke-Native (Join-Path $PgBin 'pg_ctl.exe') @('register', '-N', $PgService, '-D', $PgData, '-S', 'auto', '-U', 'NT AUTHORITY\NetworkService')
}
Start-Service $PgService
$psql = Join-Path $PgBin 'psql.exe'
for ($i = 0; $i -lt 30; $i++) {
    & (Join-Path $PgBin 'pg_isready.exe') -h localhost -p $settings.pgPort | Out-Null
    if ($LASTEXITCODE -eq 0) { break }
    Start-Sleep -Seconds 2
}
$hasDb = & $psql -h localhost -p $settings.pgPort -U postgres -tAc "SELECT 1 FROM pg_database WHERE datname='moodle'"
if ($hasDb -ne '1') {
    Invoke-Native $psql @('-h', 'localhost', '-p', "$($settings.pgPort)", '-U', 'postgres', '-v', 'ON_ERROR_STOP=1', '-c', "CREATE ROLE moodle LOGIN PASSWORD '$($settings.dbPassword)'")
    Invoke-Native $psql @('-h', 'localhost', '-p', "$($settings.pgPort)", '-U', 'postgres', '-v', 'ON_ERROR_STOP=1', '-c', "CREATE DATABASE moodle OWNER moodle ENCODING 'UTF8' TEMPLATE template0")
}

# ---------------------------------------------------------------------------
Step 'Code e-COUSP'
$SrcDir = Join-Path $Root 'src'
if ($SourceDir) {
    $SrcDir = (Resolve-Path $SourceDir).Path
    Info "Source locale : $SrcDir"
} else {
    $git = (Get-Command git.exe -ErrorAction SilentlyContinue).Source
    if (-not $git) { $git = 'C:\Program Files\Git\cmd\git.exe' }
    if (-not (Test-Path $git)) {
        Info 'Installation de Git pour Windows'
        $gitRel = Invoke-RestMethod -UseBasicParsing 'https://api.github.com/repos/git-for-windows/git/releases/latest'
        $asset = $gitRel.assets | Where-Object { $_.name -match '^Git-[\d.]+-64-bit\.exe$' } | Select-Object -First 1
        $gi = Join-Path $Downloads $asset.name
        Get-File $asset.browser_download_url $gi
        $p = Start-Process -FilePath $gi -ArgumentList '/VERYSILENT', '/NORESTART', '/NOCANCEL', '/SP-', '/SUPPRESSMSGBOXES' -Wait -PassThru
        if ($p.ExitCode -ne 0) { Fail "installation de Git : code $($p.ExitCode)." }
        $git = 'C:\Program Files\Git\cmd\git.exe'
    }
    $key = Join-Path $Secrets 'deploy_key'
    if (-not (Test-Path $key)) {
        Invoke-Native 'C:\Program Files\Git\usr\bin\ssh-keygen.exe' @('-q', '-t', 'ed25519', '-N', '""', '-C', "deploiement-ecousp@$env:COMPUTERNAME", '-f', $key)
    }
    $env:GIT_SSH_COMMAND = "ssh -i '$($key -replace '\\', '/')' -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new"
    while ($true) {
        $ErrorActionPreference = 'Continue'
        & $git ls-remote $Repo 2>&1 | Out-Null
        $lsOk = ($LASTEXITCODE -eq 0)
        $ErrorActionPreference = 'Stop'
        if ($lsOk) { break }
        if ($NonInteractive) { Fail 'le dépôt GitHub refuse la clé de déploiement.' }
        Write-Host ''
        Write-Host '    Le dépôt est privé : ce serveur a besoin d''une clé de lecture.' -ForegroundColor Yellow
        Write-Host '    1. Ouvrir https://github.com/christiankass/e-cousp/settings/keys/new'
        Write-Host '    2. Title : VPS Windows   (ne PAS cocher « Allow write access »)'
        Write-Host '    3. Key : coller la ligne ci-dessous, puis « Add key »'
        Write-Host ''
        Write-Host (Get-Content "$key.pub")
        Write-Host ''
        Read-Host '    Appuyer sur Entrée une fois la clé ajoutée' | Out-Null
    }
    if (Test-Path (Join-Path $SrcDir '.git')) {
        Invoke-Native $git @('-C', $SrcDir, 'fetch', '-q', 'origin', $Branch)
        Invoke-Native $git @('-C', $SrcDir, 'checkout', '-q', $Branch)
        Invoke-Native $git @('-C', $SrcDir, 'merge', '-q', '--ff-only', "origin/$Branch")
    } else {
        Invoke-Native $git @('clone', '-q', '--branch', $Branch, $Repo, $SrcDir)
    }
    Invoke-Native $git @('-C', $SrcDir, 'config', 'core.sshCommand', $env:GIT_SSH_COMMAND)
}

# ---------------------------------------------------------------------------
Step 'Moodle 4.5 et paquet de langue français'
if (-not (Test-Path (Join-Path $MoodleDir 'version.php'))) {
    $zip = Join-Path $Downloads 'moodle-latest-405.zip'
    Get-File 'https://download.moodle.org/download.php/direct/stable405/moodle-latest-405.zip' $zip
    Invoke-Native tar.exe @('-xf', $zip, '-C', $Root)            # crée $Root\moodle
}
if (-not (Test-Path (Join-Path $LangDir 'fr\langconfig.php'))) {
    $zip = Join-Path $Downloads 'fr.zip'
    Get-File 'https://download.moodle.org/download.php/direct/langpack/4.5/fr.zip' $zip
    Invoke-Native tar.exe @('-xf', $zip, '-C', $LangDir)
}
foreach ($pl in @('local\ecousp', 'theme\ecousp', 'payment\gateway\ecousp')) {
    $from = Join-Path $SrcDir "moodle-plugins\$pl"
    $to = Join-Path $MoodleDir $pl
    & robocopy.exe $from $to /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -ge 8) { Fail "copie du plugin $pl." }
}
New-Item -ItemType Directory -Force -Path $DataDir | Out-Null

# ---------------------------------------------------------------------------
Step 'Site IIS « e-COUSP » et pool d''applications'
if (-not (Test-Path "IIS:\AppPools\$PoolName")) {
    Invoke-Native $appcmd @('add', 'apppool', "/name:$PoolName", '/managedRuntimeVersion:', '/managedPipelineMode:Integrated')
}
Invoke-Native $appcmd @('set', 'apppool', $PoolName, '/processModel.idleTimeout:00:00:00', '/recycling.periodicRestart.time:00:00:00') | Out-Null
$hostHeader = ''
if ($settings.domain) { $hostHeader = $settings.domain }
function Assert-BindingFree([int]$Port, [string]$HostName) {
    $conflict = Get-WebBinding -Protocol http | Where-Object { $_.bindingInformation -eq "*:${Port}:$HostName" }
    if ($conflict) { Fail "le port $Port (hôte « $HostName ») est déjà pris par un autre site IIS : relancer avec -HttpPort ou -Domain." }
    $listener = Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($listener -and $listener.OwningProcess -ne 4) {
        $pn = (Get-Process -Id $listener.OwningProcess).ProcessName
        Fail "le port $Port est utilisé par $pn (hors IIS) : relancer avec -HttpPort 8085 par exemple."
    }
}
$bindingInfo = "*:$($settings.httpPort):$hostHeader"
if (-not (Get-Website -Name $SiteName -ErrorAction SilentlyContinue)) {
    Assert-BindingFree $settings.httpPort $hostHeader
    Invoke-Native $appcmd @('add', 'site', "/name:$SiteName", "/physicalPath:$MoodleDir", "/bindings:http/$bindingInfo")
    Invoke-Native $appcmd @('set', 'app', "$SiteName/", "/applicationPool:$PoolName")
} elseif (-not (Get-WebBinding -Name $SiteName -Protocol http | Where-Object { $_.bindingInformation -eq $bindingInfo })) {
    Assert-BindingFree $settings.httpPort $hostHeader
    New-WebBinding -Name $SiteName -Protocol http -IPAddress '*' -Port $settings.httpPort -HostHeader $hostHeader
    Info "Adresse ajoutée au site : http://$hostHeader (port $($settings.httpPort))."
}
$cgi = Join-Path $Php 'php-cgi.exe'
$fcgi = Get-WebConfiguration "/system.webServer/fastCgi/application[@fullPath='$cgi']"
if (-not $fcgi) {
    Invoke-Native $appcmd @('set', 'config', '/section:system.webServer/fastCgi', "/+[fullPath='$cgi',maxInstances='0',instanceMaxRequests='10000',activityTimeout='600',requestTimeout='600']", '/commit:apphost')
    Invoke-Native $appcmd @('set', 'config', '/section:system.webServer/fastCgi', "/+[fullPath='$cgi'].environmentVariables.[name='PHP_FCGI_MAX_REQUESTS',value='10000']", '/commit:apphost')
    Invoke-Native $appcmd @('set', 'config', '/section:system.webServer/fastCgi', "/+[fullPath='$cgi'].environmentVariables.[name='PHPRC',value='$Php']", '/commit:apphost')
}
$h = Get-WebConfiguration -PSPath 'MACHINE/WEBROOT/APPHOST' -Location $SiteName -Filter "system.webServer/handlers/add[@name='PHP-ecousp']"
if (-not $h) {
    Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/handlers', "/+[name='PHP-ecousp',path='*.php',verb='GET,HEAD,POST,PUT,DELETE,PATCH,OPTIONS',modules='FastCgiModule',scriptProcessor='$cgi',resourceType='Either',requireAccess='Script']", '/commit:apphost')
    Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/defaultDocument', '/+files.[@start,value=''index.php'']', '/commit:apphost') @(0, 183)
    Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/security/requestFiltering', '/requestLimits.maxAllowedContentLength:536870912', '/allowDoubleEscaping:true', '/commit:apphost')
    foreach ($seg in @('vendor', 'node_modules', 'behat', 'fixtures')) {
        Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/security/requestFiltering', "/+hiddenSegments.[segment='$seg']", '/commit:apphost')
    }
    Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/httpErrors', '/existingResponse:PassThrough', '/commit:apphost')
}
# Les visiteurs anonymes s'exécutent sous l'identité du pool (et non IUSR) : seul le pool
# « ecousp » a le droit d'écrire dans moodledata.
Invoke-Native $appcmd @('set', 'config', $SiteName, '/section:system.webServer/security/authentication/anonymousAuthentication', '/userName:', '/commit:apphost') | Out-Null

# Sources des cours COUSP (leçons, quiz et évaluations finales AVEC leurs réponses), scripts et
# tests du plugin : lus par Moodle, jamais servis par IIS. Mêmes règles que Nginx (docker/nginx).
$rf = '/section:system.webServer/security/requestFiltering'
foreach ($seq in @('/local/ecousp/courses/', '/local/ecousp/cli/', '/local/ecousp/tests/')) {
    Invoke-Native $appcmd @('set', 'config', $SiteName, $rf, "/+denyUrlSequences.[sequence='$seq']", '/commit:apphost') @(0, 183) | Out-Null
}
foreach ($ext in @('.gift', '.feature', '.sh', '.ps1', '.sql', '.dist')) {
    Invoke-Native $appcmd @('set', 'config', $SiteName, $rf, "/+fileExtensions.[fileExtension='$ext',allowed='false']", '/commit:apphost') @(0, 183) | Out-Null
}
# En-têtes de sécurité (Moodle envoie lui-même X-Frame-Options).
$headers = [ordered]@{
    'X-Content-Type-Options' = 'nosniff'
    'Referrer-Policy' = 'strict-origin-when-cross-origin'
    'Content-Security-Policy' = "frame-ancestors 'self'; object-src 'none'; base-uri 'self'"
    'Permissions-Policy' = 'camera=(), microphone=(), geolocation=(), payment=()'
}
$hdrFilter = 'system.webServer/httpProtocol/customHeaders'
foreach ($name in $headers.Keys) {
    Remove-WebConfigurationProperty -PSPath 'MACHINE/WEBROOT/APPHOST' -Location $SiteName -Filter $hdrFilter -Name '.' -AtElement @{ name = $name } -ErrorAction SilentlyContinue
    Add-WebConfigurationProperty -PSPath 'MACHINE/WEBROOT/APPHOST' -Location $SiteName -Filter $hdrFilter -Name '.' -Value @{ name = $name; value = $headers[$name] }
}

$poolSid = "IIS AppPool\$PoolName"
Invoke-Native icacls.exe @($MoodleDir, '/grant', "${poolSid}:(OI)(CI)RX", '/Q') | Out-Null
Invoke-Native icacls.exe @($LangDir, '/grant', "${poolSid}:(OI)(CI)RX", '/Q') | Out-Null
Invoke-Native icacls.exe @($Php, '/grant', "${poolSid}:(OI)(CI)RX", '/Q') | Out-Null
Invoke-Native icacls.exe @($DataDir, '/grant', "${poolSid}:(OI)(CI)M", '/Q') | Out-Null
Invoke-Native icacls.exe @($TmpDir, '/grant', "${poolSid}:(OI)(CI)M", '/Q') | Out-Null
Invoke-Native icacls.exe @($LogDir, '/grant', "${poolSid}:(OI)(CI)M", '/Q') | Out-Null

# Pare-feu Windows.
foreach ($port in @($settings.httpPort, 443)) {
    if ($port -eq 443 -and -not $settings.domain) { continue }
    $rule = "e-COUSP TCP $port"
    if (-not (Get-NetFirewallRule -DisplayName $rule -ErrorAction SilentlyContinue)) {
        New-NetFirewallRule -DisplayName $rule -Direction Inbound -Protocol TCP -LocalPort $port -Action Allow | Out-Null
    }
}
Start-Website -Name $SiteName -ErrorAction SilentlyContinue

# ---------------------------------------------------------------------------
if ($settings.domain -and -not $settings.https) {
    Step "Certificat HTTPS Let's Encrypt pour $($settings.domain) (win-acme)"
    $wacsDir = Join-Path $Root 'win-acme'
    $wacs = Join-Path $wacsDir 'wacs.exe'
    try {
        if (-not (Test-Path $wacs)) {
            $wr = Invoke-RestMethod -UseBasicParsing 'https://api.github.com/repos/win-acme/win-acme/releases/latest'
            # Archive principale « win-acme.vX.x64.trimmed.zip » ; les autres sont des greffons (gnutls…).
            $zips = @($wr.assets | Where-Object { $_.name -match '^win-acme\..*x64.*\.zip$' })
            $asset = $zips | Where-Object { $_.name -match 'trimmed' } | Select-Object -First 1
            if (-not $asset) { $asset = $zips | Select-Object -First 1 }
            if (-not $asset) { throw "aucune archive x64 dans la version $($wr.tag_name) de win-acme ($(@($wr.assets.name) -join ', '))" }
            Info "win-acme $($wr.tag_name) : $($asset.name)"
            $zip = Join-Path $Downloads $asset.name
            Get-File $asset.browser_download_url $zip
            Expand-Archive -Path $zip -DestinationPath $wacsDir -Force
            if (-not (Test-Path $wacs)) {
                $found = Get-ChildItem -Path $wacsDir -Recurse -Filter 'wacs.exe' | Select-Object -First 1
                if (-not $found) { throw 'wacs.exe absent de l''archive win-acme' }
                $wacs = $found.FullName
            }
        }
        # Tâche de renouvellement laissée par une ancienne copie de win-acme (« does not look healthy ») :
        # on la retire, win-acme la recrée avec le bon chemin.
        Get-ScheduledTask -TaskName 'win-acme*' -ErrorAction SilentlyContinue |
            Where-Object { @($_.Actions | Where-Object { $_.Execute -and ($_.Execute.Trim('"') -ne $wacs) }).Count -gt 0 } |
            ForEach-Object { Info "Ancienne tâche win-acme retirée : $($_.TaskName)"; Unregister-ScheduledTask -TaskName $_.TaskName -TaskPath $_.TaskPath -Confirm:$false }
        $siteId = (Get-Website -Name $SiteName).id
        # win-acme 2.4+ (simple-acme) utilise ZeroSSL par défaut : on impose Let's Encrypt.
        $wargs = @('--baseuri', 'https://acme-v02.api.letsencrypt.org/',
            '--source', 'iis', '--siteid', "$siteId", '--host', $settings.domain, '--installation', 'iis',
            '--accepttos', '--emailaddress', $settings.adminEmail, '--closeonfinish')
        $wp = Start-Process -FilePath $wacs -ArgumentList $wargs -NoNewWindow -PassThru
        $null = $wp.Handle  # PowerShell 5.1 : sans cela, ExitCode reste vide après WaitForExit(délai)
        if (-not $wp.WaitForExit(600000)) { $wp.Kill(); Info 'win-acme ne répond plus (10 minutes) : arrêté.' }
        # Le certificat est en place si IIS a une liaison https pour ce domaine (le code de sortie
        # de win-acme n'est pas fiable : avertissements sur la tâche planifiée, etc.).
        $httpsBinding = Get-WebBinding -Name $SiteName -Protocol https |
            Where-Object { $_.bindingInformation -like "*:443:$($settings.domain)" }
        if ($httpsBinding) {
            if (-not (Get-ScheduledTask -TaskName 'win-acme*' -ErrorAction SilentlyContinue)) {
                Start-Process -FilePath $wacs -ArgumentList @('--setuptaskscheduler', '--closeonfinish') -NoNewWindow -Wait
            }
            $settings.https = $true
            Write-Utf8NoBom $SettingsFile ($settings | ConvertTo-Json)
            Info 'Certificat installé, renouvellement automatique programmé par win-acme.'
        }
    } catch {
        Info "win-acme : $($_.Exception.Message)"
    }
    if (-not $settings.https) {
        Write-Host '    Certificat non obtenu : le site démarre en HTTP. Vérifier que le domaine pointe vers ce serveur, puis relancer ce script.' -ForegroundColor Yellow
    }
}
if ($settings.https) { $wwwroot = "https://$($settings.domain)" } else { $wwwroot = $wwwHttp }

# ---------------------------------------------------------------------------
Step 'Configuration Moodle (config.php)'
function PhpStr([string]$s) { return "'" + ($s -replace '\\', '\\' -replace "'", "\'") + "'" }
$smtpBlock = ''
if ($settings.smtpUser) {
    $smtpBlock = @"
`$CFG->smtphosts = 'smtp.gmail.com:587';
`$CFG->smtpsecure = 'tls';
`$CFG->smtpauthtype = 'LOGIN';
`$CFG->smtpuser = $(PhpStr $settings.smtpUser);
`$CFG->smtppass = $(PhpStr $settings.smtpPassword);
"@
    $noreply = $settings.smtpUser
} elseif ($settings.domain) { $noreply = "noreply@$($settings.domain)" } else { $noreply = 'noreply@ecousp.local' }
$sslLine = ''
$config = @"
<?php
// Configuration Moodle e-COUSP RDC (Windows Server, IIS). Générée par install-ecousp.ps1 :
// contient des secrets, ne jamais la copier ailleurs que dans les sauvegardes.
unset(`$CFG);
global `$CFG;
`$CFG = new stdClass();
`$CFG->dbtype    = 'pgsql';
`$CFG->dblibrary = 'native';
`$CFG->dbhost    = 'localhost';
`$CFG->dbname    = 'moodle';
`$CFG->dbuser    = 'moodle';
`$CFG->dbpass    = $(PhpStr $settings.dbPassword);
`$CFG->prefix    = 'mdl_';
`$CFG->dboptions = ['dbpersist' => 0, 'dbport' => $($settings.pgPort)];
`$CFG->wwwroot   = $(PhpStr $wwwroot);
`$CFG->dataroot  = $(PhpStr ($DataDir -replace '\\', '/'));
`$CFG->admin     = 'admin';
`$CFG->directorypermissions = 02777;
`$CFG->langotherroot = $(PhpStr ($LangDir -replace '\\', '/'));
`$CFG->noreplyaddress = $(PhpStr $noreply);
$smtpBlock
`$CFG->cronclionly = true;
`$CFG->disableupdateautodeploy = true;
// Chemins des programmes externes réglables seulement ici, jamais depuis l'administration.
`$CFG->preventexecpath = true;
$sslLine
require_once(__DIR__ . '/lib/setup.php');
"@
$configPath = Join-Path $MoodleDir 'config.php'
Write-Utf8NoBom $configPath $config
Invoke-Native icacls.exe @($configPath, '/inheritance:r', '/grant:r', '*S-1-5-32-544:F', '/grant:r', '*S-1-5-18:F', '/grant:r', "${poolSid}:R") | Out-Null

# ---------------------------------------------------------------------------
function Moodle-Cli([string[]]$a, [int[]]$ok = @(0)) {
    Push-Location $MoodleDir
    try { Invoke-Native $PhpExe $a $ok } finally { Pop-Location }
}
$installed = & $psql -h localhost -p $settings.pgPort -U postgres -d moodle -tAc "SELECT 1 FROM pg_tables WHERE tablename='mdl_config'"
if ($installed -eq '1') {
    Step 'Moodle déjà installé : mise à niveau'
    Moodle-Cli @('admin\cli\upgrade.php', '--non-interactive')
} else {
    Step 'Installation de Moodle et des plugins e-COUSP (5 à 15 minutes)'
    Moodle-Cli @('admin\cli\install_database.php', '--agree-license', '--lang=fr', '--adminuser=admin',
        "--adminpass=$($settings.adminPassword)", "--adminemail=$($settings.adminEmail)",
        '--fullname=e-COUSP RDC', '--shortname=e-COUSP')
    # Nom complet avec accents : écrit en UTF-8 par PHP (la ligne de commande Windows les abîme).
    $fix = Join-Path $TmpDir 'ecousp-sitename.php'
    Write-Utf8NoBom $fix @"
<?php
define('CLI_SCRIPT', true);
require('$($MoodleDir -replace '\\', '/')/config.php');
`$DB->set_field('course', 'fullname', 'e-COUSP RDC - Académie des Urgences de Santé Publique', ['id' => SITEID]);
"@
    Moodle-Cli @($fix)
    Remove-Item $fix
    $cfg = [ordered]@{
        passwordpolicy = '1'; minpasswordlength = '10'; lockoutthreshold = '5'; cookiehttponly = '1'
        lang = 'fr'; timezone = 'Africa/Kinshasa'; enableblogs = '0'
        registerauth = 'email'; authloginviaemail = '1'; emailchangeconfirmation = '1'
        defaulthomepage = '0'; frontpage = ''; frontpageloggedin = ''
    }
    foreach ($k in $cfg.Keys) { Moodle-Cli @('admin\cli\cfg.php', "--name=$k", "--set=$($cfg[$k])") }
    Moodle-Cli @('payment\gateway\ecousp\cli\setup.php')
}
if ($settings.https) { Moodle-Cli @('admin\cli\cfg.php', '--name=cookiesecure', '--set=1') }
# Sans boîte d'envoi, l'e-mail de confirmation ne partirait pas : les comptes sont alors
# créés sans confirmation. Avec -SmtpUser, la confirmation revient.
if ($settings.smtpUser) { $confirm = '1' } else { $confirm = '0' }
Moodle-Cli @('admin\cli\cfg.php', '--component=local_ecousp', '--name=signupconfirmemail', "--set=$confirm")
Moodle-Cli @('admin\cli\purge_caches.php')

# ---------------------------------------------------------------------------
# PHP garde config.php en cache (opcache) : on arrête le pool et les processus PHP du site
# (seulement ceux de C:\ecousp\php, pas ceux d'autres applications), puis on redémarre.
if ((Get-WebAppPoolState -Name $PoolName).Value -ne 'Stopped') { Stop-WebAppPool -Name $PoolName }
for ($i = 0; $i -lt 30 -and (Get-WebAppPoolState -Name $PoolName).Value -ne 'Stopped'; $i++) { Start-Sleep -Seconds 1 }
Get-CimInstance Win32_Process -Filter "Name = 'php-cgi.exe'" | Where-Object { $_.ExecutablePath -eq $cgi } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Start-WebAppPool -Name $PoolName

Step 'Tâches planifiées : cron Moodle (chaque minute) et sauvegarde (chaque nuit à 2 h 30)'
$cronAction = New-ScheduledTaskAction -Execute $PhpExe -Argument "`"$MoodleDir\admin\cli\cron.php`" --keep-alive=0" -WorkingDirectory $MoodleDir
$cronTrigger = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 1)
$taskSettings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 2) -StartWhenAvailable
Register-ScheduledTask -TaskName 'e-COUSP cron' -Action $cronAction -Trigger $cronTrigger -Settings $taskSettings -User 'SYSTEM' -RunLevel Highest -Force | Out-Null
$backupScript = Join-Path $SrcDir 'deploy\windows\backup-ecousp.ps1'
$bkAction = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$backupScript`" -Root `"$Root`""
$bkTrigger = New-ScheduledTaskTrigger -Daily -At '02:30'
Register-ScheduledTask -TaskName 'e-COUSP sauvegarde' -Action $bkAction -Trigger $bkTrigger -Settings $taskSettings -User 'SYSTEM' -RunLevel Highest -Force | Out-Null
Start-ScheduledTask -TaskName 'e-COUSP cron'

# ---------------------------------------------------------------------------
if ($settings.smtpUser) {
    Step "Test d'envoi d'un e-mail à $($settings.adminEmail)"
    Push-Location $MoodleDir
    & $PhpExe 'local\ecousp\cli\test_email.php' "--to=$($settings.adminEmail)"
    if ($LASTEXITCODE -ne 0) { Info "L'e-mail n'est pas parti : vérifier le mot de passe d'application (relancer avec un nouveau fichier de réglages)." }
    Pop-Location
}

$cred = Join-Path $Secrets 'identifiants.txt'
Write-Utf8NoBom $cred @"
e-COUSP RDC - identifiants
Adresse : $wwwroot
Administrateur : admin
Mot de passe : $($settings.adminPassword)
Changer ce mot de passe à la première connexion.
"@

Step 'Vérification'
$code = 0
for ($i = 0; $i -lt 20; $i++) {
    try {
        $r = Invoke-WebRequest -UseBasicParsing -Uri "$wwwHttp/login/index.php" -MaximumRedirection 0 -ErrorAction Stop
        $code = $r.StatusCode
    } catch { if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode } }
    if ($code -eq 200 -or $code -eq 303) { break }
    Start-Sleep -Seconds 3
}
Info "Page de connexion : HTTP $code"
if ($code -ne 200 -and $code -ne 303) {
    Write-Host "    Le site ne répond pas normalement : voir $LogDir\php-errors.log et les journaux IIS (C:\inetpub\logs\LogFiles)." -ForegroundColor Yellow
}

Write-Host ''
Write-Host "e-COUSP est en ligne : $wwwroot" -ForegroundColor Green
Write-Host "Identifiants administrateur : $cred"
Write-Host "Mise à jour : powershell -ExecutionPolicy Bypass -File $SrcDir\deploy\windows\update-ecousp.ps1"
Write-Host "Sauvegardes : $Root\backups"
