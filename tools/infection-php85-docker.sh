#!/usr/bin/env bash

set -euo pipefail

php_binary="${PHP85_BIN:-php8.5}"
if ! command -v "$php_binary" >/dev/null 2>&1; then
    echo "PHP 8.5 binary not found: $php_binary" >&2
    exit 2
fi

if ! "$php_binary" -n -r 'exit(extension_loaded("mbstring") ? 1 : 0);'; then
    echo "PHP 8.5 must load mbstring dynamically; php -n still has mbstring." >&2
    exit 2
fi

if ! "$php_binary" -r 'exit(extension_loaded("mbstring") && extension_loaded("xdebug") ? 0 : 1);'; then
    echo "PHP 8.5 requires mbstring and xdebug in the normal configuration." >&2
    exit 2
fi

repo_dir=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
php_ini_dir=$($php_binary --ini | sed -n 's/^Scan for additional .ini files in: *//p')
php_ini_dir=${php_ini_dir#\"}
php_ini_dir=${php_ini_dir%\"}
if [[ -z "$php_ini_dir" || ! -d "$php_ini_dir" ]]; then
    echo "Unable to locate the PHP 8.5 CLI configuration directory." >&2
    exit 2
fi

temporary_conf=$(mktemp -d)
trap 'rm -rf "$temporary_conf"' EXIT

for ini_file in "$php_ini_dir"/*.ini; do
    case "$ini_file" in
        *zmatrix.ini|*cuda.ini.disabled)
            continue
            ;;
    esac

    cp "$ini_file" "$temporary_conf/$(basename "$ini_file")"
done

docker run --rm \
    --user "$(id -u):$(id -g)" \
    -e PHP_INI_SCAN_DIR=/tmp/php-conf \
    -v "$temporary_conf":/tmp/php-conf:ro \
    -v "$repo_dir":/app \
    -w /app \
    -v "$(command -v "$php_binary")":/usr/local/bin/php:ro \
    -v /usr/lib/php:/usr/lib/php:ro \
    -v /usr/lib/x86_64-linux-gnu:/usr/lib/x86_64-linux-gnu:ro \
    -v /lib/x86_64-linux-gnu:/lib/x86_64-linux-gnu:ro \
    debian:trixie \
    /usr/local/bin/php -d xdebug.mode=coverage \
    vendor/bin/infection \
    --configuration=infection.json5 \
    --test-framework=phpunit \
    --only-covered \
    --threads=1 \
    --min-msi=90 \
    --min-covered-msi=90 \
    --initial-tests-php-options='-d error_log=/tmp/scalar-methods-infection-85.log'

php8.5 tools/check-mutation.php infection-summary.log
