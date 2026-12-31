#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
mkdir -p var/uploads var/sessions
chmod 700 var
socket="$PWD/var/mysql.sock"
data="$PWD/var/mysql"
port="${FARM_PORT:-8080}"
unset FARM_DSN FARM_USER FARM_PASSWORD
[[ "$port" =~ ^[0-9]{1,5}$ && "$port" -ge 1024 && "$port" -le 65535 ]] || { echo 'Choose a port from 1024 to 65535.'; exit 1; }
exec 9>var/server.lock
# An earlier launcher may still have Apache workers releasing this lock.
flock -w 2 9 || { echo "FarmConnect is already running. See var/url for the address."; exit 1; }

if [[ ! -d "$data/mysql" ]]; then
    mariadb-install-db --no-defaults --datadir="$data" --skip-test-db \
        --auth-root-authentication-method=socket --auth-root-socket-user="$(id -un)" >var/install.log
fi
mariadbd --no-defaults --datadir="$data" --socket="$socket" --skip-networking \
    --pid-file="$PWD/var/mysql.pid" --log-error="$PWD/var/database.log" --innodb-buffer-pool-size=64M &
database_pid=$!
cleanup() {
    if [[ -n "${web_pid:-}" ]]; then
        kill "$web_pid" 2>/dev/null || true
        wait "$web_pid" 2>/dev/null || true
    fi
    kill "$database_pid" 2>/dev/null || true
    wait "$database_pid" || true
}
trap cleanup EXIT
trap 'exit 0' INT TERM
for attempt in {1..100}; do
    if mariadb-admin --no-defaults --socket="$socket" ping &>/dev/null; then break; fi
    if ! kill -0 "$database_pid" 2>/dev/null; then tail var/database.log; exit 1; fi
    sleep .1
done
if [[ ! -s var/db-password ]]; then
    php -r 'echo bin2hex(random_bytes(24));' > var/db-password
fi
password=$(cat var/db-password)
[[ "$password" =~ ^[0-9a-f]{48}$ ]] || { echo 'Invalid var/db-password'; exit 1; }
mariadb --no-defaults --socket="$socket" <<SQL
CREATE DATABASE IF NOT EXISTS farmconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'farm_app'@'localhost' IDENTIFIED BY '$password';
GRANT SELECT, INSERT, UPDATE ON farmconnect.* TO 'farm_app'@'localhost';
SQL
mariadb --no-defaults --socket="$socket" farmconnect < database/schema.sql
for table in products purchase_requests; do
    if [[ -z "$(mariadb --no-defaults --socket="$socket" farmconnect -N -e "SHOW COLUMNS FROM $table LIKE 'pickup_area'")" ]]; then
        mariadb --no-defaults --socket="$socket" farmconnect < "database/upgrade-$table.sql"
    fi
done
php bin/setup.php --demo
echo "http://127.0.0.1:$port" > var/url
echo "Open $(cat var/url)   •   Local sign-ins: var/demo-accounts.txt   •   Ctrl+C to stop"
export FARM_ROOT="$PWD" FARM_PORT="$port"
export FARM_OS_USER="$(id -un)" FARM_OS_GROUP="$(id -gn)"
export FARM_PHP_MODULE="/usr/lib/apache2/modules/libphp$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;').so"
if command -v apache2 >/dev/null && [[ -f "$FARM_PHP_MODULE" ]]; then
    apache2 -f "$PWD/bin/apache-local.conf" -DFOREGROUND &
else
    php -d upload_max_filesize=5M -d post_max_size=6M -d display_errors=0 \
        -d session.save_path="$PWD/var/sessions" -S "127.0.0.1:$port" -t public &
fi
web_pid=$!
wait "$web_pid"
