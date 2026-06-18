# ZIP solo con vendor/ — para reparar instalaciones cPanel donde falta symfony u otros paquetes.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$outDir = Join-Path $root 'deploy'
$zipPath = Join-Path $outDir 'dominoled_pro-vendor-solo.zip'
$vendorPath = Join-Path $root 'vendor'

if (-not (Test-Path $vendorPath)) {
    Write-Error "No existe vendor/. Ejecute primero: composer install --no-dev"
}

if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir | Out-Null
}

if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

Compress-Archive -Path $vendorPath -DestinationPath $zipPath -Force
$sizeMb = [math]::Round((Get-Item $zipPath).Length / 1MB, 2)

Write-Host ""
Write-Host "ZIP vendor/ generado:"
Write-Host "  $zipPath"
Write-Host "  Tamanio: ${sizeMb} MB"
Write-Host ""
Write-Host "cPanel: subir a dominoled_pro/, extraer, debe quedar dominoled_pro/vendor/autoload.php"
Write-Host ""
