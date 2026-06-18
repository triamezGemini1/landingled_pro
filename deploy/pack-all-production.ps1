# Genera todos los paquetes para subida limpia a produccion.
$ErrorActionPreference = 'Stop'
$deployDir = $PSScriptRoot
$root = Split-Path -Parent $deployDir

Write-Host "=== 1/3 Compilar CSS landing ==="
Push-Location $root
npm run build:landing
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Pop-Location

Write-Host ""
Write-Host "=== 2/3 ZIP produccion completo ==="
& (Join-Path $deployDir 'pack-for-hosting.ps1')
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ""
Write-Host "=== 3/3 ZIP vendor por partes (respaldo cPanel) ==="
& (Join-Path $deployDir 'pack-vendor-parts.ps1')
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$partesZip = Join-Path $deployDir 'dominoled_pro-vendor-partes.zip'
if (Test-Path $partesZip) { Remove-Item $partesZip -Force }
Compress-Archive -Path (Join-Path $deployDir 'vendor-partes\*') -DestinationPath $partesZip -Force

Write-Host ""
Write-Host "=========================================="
Write-Host "  PAQUETES LISTOS PARA SUBIR"
Write-Host "=========================================="
Write-Host ""
Write-Host "  OBLIGATORIO:"
Write-Host "    deploy\dominoled_pro-produccion-completo.zip"
Write-Host ""
Write-Host "  RESPALDO (si vendor incompleto en cPanel):"
Write-Host "    deploy\dominoled_pro-vendor-partes.zip"
Write-Host ""
Write-Host "  GUIA:"
Write-Host "    INSTALACION-LIMPIA-CPANEL.txt"
Write-Host ""
