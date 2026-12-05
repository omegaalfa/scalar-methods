#!/usr/bin/env bash

set -euo pipefail

repo_dir=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
image_name="${SCALAR_METHODS_PHP85_IMAGE:-scalar-methods-php85-infection:local}"
report_dir="${SCALAR_METHODS_INFECTION_REPORT_DIR:-/tmp/scalar-methods-infection-reports}"

if ! command -v docker >/dev/null 2>&1; then
    echo 'Docker is required for the isolated PHP 8.5 Infection run.' >&2
    exit 2
fi

docker build --pull \
    --file "$repo_dir/tools/docker/php85-infection.Dockerfile" \
    --tag "$image_name" \
    "$repo_dir/tools/docker"

docker run --rm \
    --user "$(id -u):$(id -g)" \
    --volume "$repo_dir:/app" \
  --volume "$report_dir:$report_dir" \
    --workdir /app \
  --env SCALAR_METHODS_NO_MBSTRING_PHP=/opt/php-no-mbstring/bin/php \
    "$image_name" \
    sh -lc 'composer install --no-interaction --prefer-dist --no-progress && composer run quality:mutation'
