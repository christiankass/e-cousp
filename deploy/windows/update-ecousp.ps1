<#
.SYNOPSIS
  Met à jour e-COUSP sur Windows Server avec la dernière version de GitHub.
  À lancer dans PowerShell « en tant qu'administrateur » :
    powershell -ExecutionPolicy Bypass -File C:\ecousp\src\deploy\windows\update-ecousp.ps1
  Ajouter -UpdateMoodleCore pour installer aussi la dernière version corrective de Moodle 4.5
  (correctifs de sécurité, à faire chaque mois).
#>
param([string]$Root = 'C:\ecousp', [switch]$UpdateMoodleCore, [switch]$NoPull)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$php = Join-Path $Root 'php\php.exe'
$moodle = Join-Path $Root 'moodle'
$src = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
function Invoke-MoodleCli([string[]]$a) {
    Push-Location $moodle
    try { & $php @a; if ($LASTEXITCODE -ne 0) { throw "php $($a -join ' ') : code $LASTEXITCODE" } } finally { Pop-Location }
}

Write-Host '==> Sauvegarde avant mise à jour' -ForegroundColor Cyan
& (Join-Path $PSScriptRoot 'backup-ecousp.ps1') -Root $Root

if (-not $NoPull) {
    Write-Host '==> Récupération de la dernière version' -ForegroundColor Cyan
    $git = 'C:\Program Files\Git\cmd\git.exe'
    $ErrorActionPreference = 'Continue'   # git écrit parfois sur stderr sans échouer (PowerShell 5.1)
    $branch = (& $git -C $src rev-parse --abbrev-ref HEAD).Trim()
    & $git -C $src fetch -q origin $branch
    if ($LASTEXITCODE -ne 0) { throw "git fetch a échoué : la nouvelle version n'a pas pu être téléchargée depuis GitHub" }
    & $git -C $src merge --ff-only "origin/$branch"
    if ($LASTEXITCODE -ne 0) { throw 'git merge a échoué' }
    $ErrorActionPreference = 'Stop'
    Write-Host ("    Branche $branch, version : " + (& $git -C $src log -1 --oneline))
}

Write-Host '==> Site en maintenance' -ForegroundColor Cyan
Invoke-MoodleCli @('admin\cli\maintenance.php', '--enable')
try {
    if ($UpdateMoodleCore) {
        Write-Host '==> Nouvelle version de Moodle 4.5' -ForegroundColor Cyan
        $zip = Join-Path $Root 'downloads\moodle-latest-405.zip'
        Invoke-WebRequest -UseBasicParsing 'https://download.moodle.org/download.php/direct/stable405/moodle-latest-405.zip' -OutFile $zip
        $stage = Join-Path $Root 'moodle-new'
        if (Test-Path $stage) { Remove-Item -Recurse -Force $stage }
        New-Item -ItemType Directory -Path $stage | Out-Null
        & tar.exe -xf $zip -C $stage
        if ($LASTEXITCODE -ne 0) { throw 'extraction de Moodle a échoué' }
        Copy-Item (Join-Path $moodle 'config.php') (Join-Path $stage 'moodle\config.php')
        $old = Join-Path $Root ("moodle-old-" + (Get-Date -Format 'yyyyMMddHHmm'))
        Stop-WebAppPool -Name 'ecousp' -ErrorAction SilentlyContinue
        Move-Item $moodle $old
        Move-Item (Join-Path $stage 'moodle') $moodle
        Remove-Item -Recurse -Force $stage
        & icacls.exe (Join-Path $moodle 'config.php') /inheritance:r /grant:r '*S-1-5-32-544:F' /grant:r '*S-1-5-18:F' /grant:r 'IIS AppPool\ecousp:R' | Out-Null
        Write-Host "    Ancienne version gardée dans $old (à supprimer après vérification)."
    }
    Write-Host '==> Plugins e-COUSP' -ForegroundColor Cyan
    foreach ($pl in @('local\ecousp', 'theme\ecousp', 'payment\gateway\ecousp')) {
        & robocopy.exe (Join-Path $src "moodle-plugins\$pl") (Join-Path $moodle $pl) /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
        if ($LASTEXITCODE -ge 8) { throw "copie du plugin $pl" }
    }
    Import-Module WebAdministration
    Restart-WebAppPool -Name 'ecousp' -ErrorAction SilentlyContinue
    Start-WebAppPool -Name 'ecousp' -ErrorAction SilentlyContinue
    Write-Host '==> Mise à niveau de Moodle' -ForegroundColor Cyan
    Invoke-MoodleCli @('admin\cli\upgrade.php', '--non-interactive')
    Invoke-MoodleCli @('admin\cli\purge_caches.php')
} finally {
    Invoke-MoodleCli @('admin\cli\maintenance.php', '--disable')
}
Write-Host '==> Mise à jour terminée' -ForegroundColor Green
