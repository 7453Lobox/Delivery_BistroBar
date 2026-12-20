#!/usr/bin/env bash
# Actualiza el CRM en el servidor con la última versión de GitHub.
# Uso (como root):  sudo -u xatrix -H bash deploy/actualizar.sh
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php8.3}"
COMPOSER="${COMPOSER:-$(command -v composer)}"

echo "==> Modo mantenimiento"
$PHP artisan down --retry=30 || true

echo "==> Descargando la última versión"
git fetch origin main
git reset --hard origin/main

echo "==> Dependencias"
$PHP "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction

echo "==> Base de datos"
$PHP artisan migrate --force
# F1-08: roles y permisos según App\Support\Permisos
$PHP artisan crm:sincronizar-permisos

echo "==> Archivos públicos (logos, fotos de productos): enlace public/storage"
[ -e public/storage ] || $PHP artisan storage:link

echo "==> Cachés"
$PHP artisan optimize:clear
$PHP artisan optimize

echo "==> Cola: los trabajadores toman el código nuevo"
$PHP artisan queue:restart
# Suelta los candados de tareas que el deploy pudo cortar (si no, la cola queda detenida)
$PHP artisan schedule:clear-cache

echo "==> Listo"
$PHP artisan up
git log --oneline -1
