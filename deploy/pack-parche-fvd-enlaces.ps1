# Parche: enlaces FVD en landings (Resultados Web, Estadisticas, Evidencia Fotografica)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$outDir = Join-Path $root 'deploy'
$zipPath = Join-Path $outDir 'dominoled_pro-parche-fvd-enlaces.zip'

Push-Location $root
npm run build:landing
if ($LASTEXITCODE -ne 0) { Pop-Location; exit $LASTEXITCODE }
Pop-Location

$files = @(
    'index.html',
    'src\v1-minimalista\index.html',
    'src\v2-dark-pro\index.html',
    'src\v3-institucional\index.html',
    'src\v4-conversion\index.html',
    'assets\css\landing.css'
)

$temp = Join-Path $env:TEMP ("dominoled_parche_" + [guid]::NewGuid().ToString())
New-Item -ItemType Directory -Path $temp | Out-Null

foreach ($rel in $files) {
    $src = Join-Path $root $rel
    if (-not (Test-Path $src)) {
        Write-Error "Falta: $rel"
    }
    $dest = Join-Path $temp $rel
    $parent = Split-Path -Parent $dest
    if (-not (Test-Path $parent)) {
        New-Item -ItemType Directory -Path $parent -Force | Out-Null
    }
    Copy-Item $src $dest -Force
}

$readme = @"
PARCHE — Enlaces al Portal FVD
==============================

Extraiga este ZIP dentro de:  public_html/dominoled_pro/

Archivos incluidos:
  index.html
  src/v1-minimalista/index.html
  src/v2-dark-pro/index.html
  src/v3-institucional/index.html
  src/v4-conversion/index.html
  assets/css/landing.css

Enlace destino (3 bloques del dossier):
  https://laestaciondeldominohoy.com/mistorneos_fvd/public/landing-spa.php

NO sobrescriba: .env, config/config.local.php, uploads/
"@
Set-Content -Path (Join-Path $temp 'PARCHE-LEEME.txt') -Value $readme -Encoding UTF8

if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
Compress-Archive -Path (Join-Path $temp '*') -DestinationPath $zipPath -Force
Remove-Item $temp -Recurse -Force

$sizeKb = [math]::Round((Get-Item $zipPath).Length / 1KB, 1)
Write-Host ""
Write-Host "Parche generado:"
Write-Host "  $zipPath"
Write-Host "  Tamanio: ${sizeKb} KB"
Write-Host ""
