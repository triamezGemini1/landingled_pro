# Genera ZIPs pequeños por paquete (cPanel suele truncar ZIPs grandes).
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$vendorPath = Join-Path $root 'vendor'
$outDir = Join-Path $PSScriptRoot 'vendor-partes'

if (-not (Test-Path $vendorPath)) {
    Write-Error 'No existe vendor/. Ejecute: composer install --no-dev'
}

if (Test-Path $outDir) {
    Remove-Item $outDir -Recurse -Force
}
New-Item -ItemType Directory -Path $outDir | Out-Null

$temp = Join-Path $env:TEMP ("vendor_parts_" + [guid]::NewGuid().ToString())
New-Item -ItemType Directory -Path $temp | Out-Null

function New-VendorPartZip {
    param(
        [string]$Name,
        [string[]]$RelativePaths
    )

    $stageVendor = Join-Path $temp 'stage_vendor'
    if (Test-Path $stageVendor) {
        Remove-Item $stageVendor -Recurse -Force
    }
    New-Item -ItemType Directory -Path (Join-Path $stageVendor 'vendor') | Out-Null

    foreach ($rel in $RelativePaths) {
        $src = Join-Path $root $rel
        if (-not (Test-Path $src)) {
            Write-Warning "Falta en origen: $rel"
            continue
        }
        $dest = Join-Path $stageVendor $rel
        $destParent = Split-Path -Parent $dest
        if (-not (Test-Path $destParent)) {
            New-Item -ItemType Directory -Path $destParent -Force | Out-Null
        }
        if ((Get-Item $src).PSIsContainer) {
            Copy-Item $src $dest -Recurse -Force
        } else {
            Copy-Item $src $dest -Force
        }
    }

    $zipPath = Join-Path $outDir "$Name.zip"
    if (Test-Path $zipPath) {
        Remove-Item $zipPath -Force
    }
    Compress-Archive -Path (Join-Path $stageVendor 'vendor') -DestinationPath $zipPath -Force

    $sizeKb = [math]::Round((Get-Item $zipPath).Length / 1KB, 1)
    Write-Host "  $Name.zip (${sizeKb} KB)"
}

Write-Host "Generando partes en: $outDir"
Write-Host ""

New-VendorPartZip -Name '01-autoload' -RelativePaths @(
    'vendor/autoload.php',
    'vendor/composer'
)

$packages = @(
    'brick',
    'fgrosse',
    'graham-campbell',
    'guzzlehttp',
    'minishlink',
    'phpmailer',
    'phpoption',
    'psr',
    'ralouphie',
    'spomky-labs',
    'symfony',
    'vlucas',
    'web-token'
)

$i = 2
foreach ($pkg in $packages) {
    $num = '{0:D2}' -f $i
    New-VendorPartZip -Name "$num-$pkg" -RelativePaths @("vendor/$pkg")
    $i++
}

# ZIP maestro con LEEME
$readme = @"
VENDOR POR PARTES — cPanel
==========================

1. En dominoled_pro/ debe existir la carpeta vendor/ (vacia o nueva).
2. Suba CADA .zip a dominoled_pro/ (NO dentro de vendor/).
3. Extraiga cada zip en dominoled_pro/ (debe crear o completar vendor/...).
4. Ordene sugerido: 01-autoload.zip, luego 02-brick ... hasta 14-web-token.
5. Verifique: api/vendor-faltantes.php en el navegador.

Si un zip no extrae todo, suba ese zip DENTRO de vendor/ y extraiga ahi.
"@
Set-Content -Path (Join-Path $outDir 'LEEME.txt') -Value $readme -Encoding UTF8

Remove-Item $temp -Recurse -Force

Write-Host ""
Write-Host "Listo. Suba todos los .zip de deploy/vendor-partes/ a cPanel."
Write-Host "Lea LEEME.txt"
