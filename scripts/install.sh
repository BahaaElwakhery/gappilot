#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

bash "$ROOT/scripts/doctor.sh"

if [ -e "$ROOT/backend/.env" ]; then
    echo "Existing backend/.env detected."
    echo "Installation stopped to protect existing configuration."
    exit 1
fi

composer install \
    --working-dir="$ROOT/backend" \
    --no-interaction \
    --prefer-dist

npm ci --prefix "$ROOT/frontend"

cp "$ROOT/backend/.env.example" "$ROOT/backend/.env"

(
    cd "$ROOT/backend"
    php artisan key:generate
)

echo
echo "Dependencies installed."
echo "Configure backend/.env and create your database."
echo "Then run migrations manually:"
echo "  cd backend && php artisan migrate"
echo
echo "No migrations or system changes were performed."
