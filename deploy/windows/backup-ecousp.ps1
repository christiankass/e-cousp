<#
.SYNOPSIS
  Sauvegarde e-COUSP sur Windows Server : base PostgreSQL, fichiers Moodle (moodledata),
  config.php et réglages. Lancée chaque nuit à 2 h 30 par la tâche planifiée « e-COUSP sauvegarde ».
  Conservation : 7 quotidiennes, 4 hebdomadaires (dimanche), 12 mensuelles (le 1er du mois).
  Les sauvegardes contiennent des mots de passe : dossier lisible par les administrateurs seulement.
#>
param([string]$Root = 'C:\ecousp', [string]$Dest = '')

$ErrorActionPreference = 'Stop'
if (-not $Dest) { $Dest = Join-Path $Root 'backups' }
$settings = Get-Content -Raw -Encoding UTF8 (Join-Path $Root 'secrets\ecousp.json') | ConvertFrom-Json
$stamp = Get-Date -Format 'yyyy-MM-dd_HHmm'
$work = Join-Path $Dest "daily\$stamp"
foreach ($d in @("$Dest\daily", "$Dest\weekly", "$Dest\monthly", $work)) { New-Item -ItemType Directory -Force -Path $d | Out-Null }
& icacls.exe $Dest /inheritance:r /grant:r '*S-1-5-32-544:(OI)(CI)F' /grant:r '*S-1-5-18:(OI)(CI)F' | Out-Null

Write-Output "$(Get-Date -Format s) début de la sauvegarde $stamp"
$env:PGPASSWORD = $settings.dbPassword
& (Join-Path $Root 'pgsql\bin\pg_dump.exe') -h localhost -p $settings.pgPort -U moodle -d moodle -Fc -f (Join-Path $work 'base.dump')
if ($LASTEXITCODE -ne 0) { throw "pg_dump a échoué (code $LASTEXITCODE)" }

& tar.exe -czf (Join-Path $work 'moodledata.tar.gz') -C (Join-Path $Root 'moodledata') `
    --exclude=./cache --exclude=./localcache --exclude=./sessions --exclude=./temp --exclude=./trashdir --exclude=./lock .
if ($LASTEXITCODE -ne 0) { throw "archive de moodledata a échoué (code $LASTEXITCODE)" }

Copy-Item (Join-Path $Root 'moodle\config.php') (Join-Path $work 'config.php')
Copy-Item (Join-Path $Root 'secrets\ecousp.json') (Join-Path $work 'ecousp.json')

if ((Get-Date).DayOfWeek -eq 'Sunday') { Copy-Item -Recurse $work (Join-Path $Dest "weekly\$stamp") }
if ((Get-Date).Day -eq 1) { Copy-Item -Recurse $work (Join-Path $Dest "monthly\$stamp") }

foreach ($keep in @(@('daily', 7), @('weekly', 4), @('monthly', 12))) {
    Get-ChildItem -Directory (Join-Path $Dest $keep[0]) | Sort-Object Name -Descending |
        Select-Object -Skip $keep[1] | Remove-Item -Recurse -Force
}
$size = (Get-ChildItem -Recurse $work | Measure-Object Length -Sum).Sum / 1MB
Write-Output ("{0} sauvegarde terminée : {1:N1} Mo dans {2}" -f (Get-Date -Format s), $size, $work)
