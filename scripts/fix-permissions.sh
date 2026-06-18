#!/bin/sh
# Corrige permisos tras subir el ZIP a Linux (Permission denied en vendor/).
# Uso (SSH, desde la carpeta del proyecto):
#   cd public_html/dominoled_pro
#   sh scripts/fix-permissions.sh

set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

echo "Corrigiendo permisos en: $ROOT"

# Directorios: lectura + ejecución (necesario para que PHP recorra vendor/)
find . -type d -exec chmod 755 {} \;

# Archivos: lectura para el usuario del servidor web
find . -type f -exec chmod 644 {} \;

# Carpetas de subida escribibles
if [ -d uploads ]; then
  chmod 775 uploads
  [ -d uploads/inventario ] && chmod 775 uploads/inventario
fi

# Scripts ejecutables
[ -f scripts/run-migrations.php ] && chmod 755 scripts/run-migrations.php 2>/dev/null || true
[ -f scripts/verify-env.php ] && chmod 755 scripts/verify-env.php 2>/dev/null || true

# Verificación rápida del archivo que suele fallar
TEST="$ROOT/vendor/symfony/deprecation-contracts/function.php"
if [ -f "$TEST" ]; then
  if [ -r "$TEST" ]; then
    echo "OK: vendor/symfony/deprecation-contracts/function.php es legible."
  else
    echo "ERROR: el archivo existe pero no es legible. Revise propietario (chown)."
    ls -la "$TEST"
    exit 1
  fi
else
  echo "AVISO: falta vendor/. Ejecute: composer install --no-dev"
  exit 1
fi

echo "Listo."
