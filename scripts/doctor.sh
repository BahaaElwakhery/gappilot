#!/usr/bin/env bash
set -Eeuo pipefail

failed=0

pass() {
    printf 'PASS: %s\n' "$1"
}

fail() {
    printf 'FAIL: %s\n' "$1"
    failed=1
}

require_command() {
    local name="$1"

    if command -v "$name" >/dev/null 2>&1; then
        pass "$name available"
    else
        fail "$name missing"
    fi
}

echo "GapPilot environment doctor"
echo

for cmd in php composer node npm git; do
    require_command "$cmd"
done

if command -v php >/dev/null 2>&1; then
    if php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then
        pass "PHP 8.3+"
    else
        fail "PHP 8.3+ required"
    fi

    for ext in pdo mbstring openssl tokenizer xml ctype fileinfo; do
        if php -r "exit(extension_loaded('$ext') ? 0 : 1);"; then
            pass "PHP extension: $ext"
        else
            fail "PHP extension missing: $ext"
        fi
    done

    if php -r 'exit(extension_loaded("pdo_mysql") || extension_loaded("pdo_pgsql") || extension_loaded("pdo_sqlite") ? 0 : 1);'; then
        pass "At least one supported PDO database driver"
    else
        fail "No supported PDO database driver"
    fi
fi

if command -v node >/dev/null 2>&1; then
    if node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 22 ? 0 : 1)'; then
        pass "Node.js 22+"
    else
        fail "Node.js 22+ required"
    fi
fi

if command -v composer >/dev/null 2>&1; then
    if composer --no-ansi --version --no-interaction 2>/dev/null |
       grep -Eq '^Composer version 2\.'; then
        pass "Composer 2"
    else
        fail "Composer 2 required"
    fi
fi

echo

if [ "$failed" -ne 0 ]; then
    echo "Environment checks failed."
    exit 1
fi

echo "Basic environment checks passed."
echo "Database connectivity has not been verified."
