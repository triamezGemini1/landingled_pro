#!/bin/sh
# Regenera vendor/ en el servidor si la subida del ZIP quedo incompleta.
# Uso: cd public_html/dominoled_pro && sh scripts/install-vendor.sh

set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

if ! command -v composer >/dev/null 2>&1; then
  echo "ERROR: composer no esta instalado."
  echo "Suba la carpeta vendor/ completa desde el ZIP o active Composer en cPanel."
  exit 1
fi

composer install --no-dev --optimize-autoloader --no-interaction

if [ -f scripts/fix-permissions.sh ]; then
  sh scripts/fix-permissions.sh
fi

php scripts/verify-vendor.php
