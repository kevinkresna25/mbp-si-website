#!/bin/sh
# Tes mbp-si-website di container sekali pakai: PHP 8.4 + MariaDB 11.8 (sama dengan Hostinger).
# Tanpa argumen: suite penuh + Pint (+ tes JS bila ada). `--js`: tes JS saja.
# Argumen lain diteruskan ke `php artisan test` (mis. --filter X).
set -eu
cd "$(dirname "$0")/.."
ID="mbp-test-$$"

cleanup() {
    docker rm -fv "$ID-db" >/dev/null 2>&1 || true  # -v: volume data MariaDB ikut terhapus
    docker network rm "$ID" >/dev/null 2>&1 || true
}
trap cleanup EXIT INT TERM

# Tes JS (node:test, tanpa dependensi): `--js` saja, atau ikut suite penuh bila ada berkas *.test.js.
if [ "${1:-}" = "--js" ] || { [ "$#" -eq 0 ] && ls resources/js/*.test.js >/dev/null 2>&1; }; then
    docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app node:22-alpine \
        sh -c 'node --test resources/js/*.test.js'
    [ "${1:-}" = "--js" ] && exit 0
fi

# Docker Hub kadang timeout dari VM: pakai image tes yang sudah ada bila build gagal.
docker build -q --target base -t mbp-test:php84 . >/dev/null \
    || { docker image inspect mbp-test:php84 >/dev/null && echo "build gagal; memakai image mbp-test:php84 yang ada" >&2; }
docker network create "$ID" >/dev/null
docker run -d --name "$ID-db" --network "$ID" \
    -e MARIADB_ROOT_PASSWORD=test -e MARIADB_DATABASE=testing mariadb:11.8 >/dev/null

i=0
until docker exec "$ID-db" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; do
    i=$((i + 1))
    [ "$i" -ge 60 ] && { echo "MariaDB tidak siap dalam 60 detik" >&2; exit 1; }
    sleep 1
done

docker run --rm -u "$(id -u):$(id -g)" --network "$ID" \
    -e HOME=/tmp -e COMPOSER_HOME=/tmp/composer \
    -e DB_CONNECTION=mariadb -e DB_HOST="$ID-db" -e DB_DATABASE=testing \
    -e DB_USERNAME=root -e DB_PASSWORD=test \
    -v "$PWD":/var/www/html mbp-test:php84 sh -c '
        set -e
        [ -f .env ] || : > .env  # konfigurasi tes datang dari phpunit.xml dan -e di atas
        composer install --no-interaction --no-progress --quiet
        if [ "$#" -gt 0 ]; then
            php artisan test "$@"
        else
            php artisan test
            vendor/bin/pint --test
        fi
    ' sh "$@"
