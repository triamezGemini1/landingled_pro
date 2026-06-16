# Empaqueta TODO el proyecto para producción (incluye vendor/, assets, src/, API, etc.)
# Excluye: .git, credenciales locales, carpeta deploy/

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$outDir = Join-Path $root 'deploy'
$zipPath = Join-Path $outDir 'dominoled_pro-produccion-completo.zip'

if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir | Out-Null
}

if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

$excludeDirs = @('.git', 'deploy', 'node_modules')
$excludeFiles = @(
    'config.local.php',
    'dominoled_pro-hosting.zip',
    'dominoled_pro-produccion-completo.zip'
)

$temp = Join-Path $env:TEMP ("dominoled_pro_deploy_" + [guid]::NewGuid().ToString())
New-Item -ItemType Directory -Path $temp | Out-Null

function Should-Skip($relativePath) {
    foreach ($d in $excludeDirs) {
        if ($relativePath -eq $d -or $relativePath.StartsWith("$d\")) { return $true }
    }
    $name = Split-Path -Leaf $relativePath
    if ($excludeFiles -contains $name) { return $true }
    return $false
}

Get-ChildItem -Path $root -Recurse -Force | ForEach-Object {
    $rel = $_.FullName.Substring($root.Length + 1)
    if (Should-Skip $rel) { return }

    $dest = Join-Path $temp $rel
    if ($_.PSIsContainer) {
        if (-not (Test-Path $dest)) {
            New-Item -ItemType Directory -Path $dest | Out-Null
        }
    } else {
        $parent = Split-Path -Parent $dest
        if (-not (Test-Path $parent)) {
            New-Item -ItemType Directory -Path $parent -Force | Out-Null
        }
        Copy-Item $_.FullName $dest -Force
    }
}

Compress-Archive -Path (Join-Path $temp '*') -DestinationPath $zipPath -Force
Remove-Item $temp -Recurse -Force

$sizeMb = [math]::Round((Get-Item $zipPath).Length / 1MB, 2)

Write-Host ""
Write-Host "ZIP de produccion completo generado:"
Write-Host "  $zipPath"
Write-Host "  Tamanio: ${sizeMb} MB"
Write-Host ""
Write-Host "Incluye: vendor/, assets/, src/, api/, admin/, database/, uploads/, .htaccess"
Write-Host "Excluye: .git, config.local.php, carpeta deploy/"
Write-Host ""
Write-Host "Subir a: html_public/dominoled_pro/"
Write-Host "Leer:    INSTALACION-PRODUCCION.txt (dentro del ZIP)"
Write-Host ""
