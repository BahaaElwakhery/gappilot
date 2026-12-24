#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$ROOT/backend/.env"

echo "GapPilot installer"
echo

if [ -e "$ENV_FILE" ] || [ -L "$ENV_FILE" ]; then
    echo "STOP: Existing backend/.env detected."
    echo "Your configuration has not been modified."
    exit 1
fi

bash "$ROOT/scripts/doctor.sh"

echo
echo "Installing Laravel dependencies..."
composer install \
    --working-dir="$ROOT/backend" \
    --no-interaction \
    --prefer-dist \
    --no-progress

echo
echo "Installing frontend dependencies..."
npm ci --prefix "$ROOT/frontend"

echo
echo "Preparing Laravel environment..."

cp "$ROOT/backend/.env.example" "$ENV_FILE"
chmod 600 "$ENV_FILE"

cleanup_on_failure() {
    local result=$?

    if [ "$result" -ne 0 ]; then
        echo "Installation failed during environment setup."
        echo "Removing the newly created .env file."
        rm -f -- "$ENV_FILE"
    fi
}

trap cleanup_on_failure EXIT

(
    cd "$ROOT/backend"
    php artisan key:generate --no-interaction
)

trap - EXIT

echo
echo "Installation completed."
echo "Configure your database in backend/.env."
echo "Create the database and grant permissions."
echo "Then review and run migrations manually:"
echo "  cd backend && php artisan migrate"
echo
echo "No database migrations or system configuration changes performed."
