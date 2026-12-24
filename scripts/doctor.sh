#!/usr/bin/env bash
set -Eeuo pipefail

failed=0

check() {
    if command -v "$2" >/dev/null 2>&1; then
        printf 'PASS: %s\n' "$1"
    else
        printf 'FAIL: %s is missing\n' "$1"
        failed=1
    fi
}

check PHP php
check Composer composer
check Node.js node
check npm npm
check Git git

if command -v php >/dev/null 2>&1; then
    php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' ||
        { echo "FAIL: PHP 8.3+ required"; failed=1; }
fi

if command -v node >/dev/null 2>&1; then
    node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 22 ? 0 : 1)' ||
        { echo "FAIL: Node.js 22+ required"; failed=1; }
fi

if [ "$failed" -ne 0 ]; then
    exit 1
fi

echo "Basic runtime checks passed."
echo "Database connectivity has not been verified."
