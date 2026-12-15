#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
php="${PHP_BINARY:-php}"
export DOCTRINE_TEST_DRIVER="${1:-sqlite}"
if (( $# )); then shift; fi
suite=(--group database --test-suffix TestCase.php tests tests/Property/*Test.php)

case "$DOCTRINE_TEST_DRIVER" in
    sqlite) ;;
    mysql)
        if ! "$php" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);'; then
            echo "Enable pdo_mysql in PHP CLI to run the MySQL tests." >&2
            exit 1
        fi
        # Only the disposable database for this run should accept these credentials.
        DOCTRINE_MYSQL_PASSWORD=$("$php" -r 'echo bin2hex(random_bytes(16));')
        export DOCTRINE_MYSQL_PASSWORD
        compose=(docker compose -f tools/mysql/compose.yml -p "doctrine1-mysql-$$")
        trap '"${compose[@]}" down --volumes' EXIT
        trap 'exit 130' INT
        trap 'exit 143' TERM
        "${compose[@]}" up --wait --wait-timeout 120
        address=$("${compose[@]}" port mysql 3306)
        export DOCTRINE_MYSQL_PORT="${address##*:}"
        suite+=(tests/Integration/Mysql/*Test.php)
        ;;
    *)
        echo "Usage: composer test-db -- [sqlite|mysql] [PHPUnit options]" >&2
        exit 2
        ;;
esac

"$php" -d apc.enable_cli=1 vendor/bin/phpunit --fail-on-empty-test-suite --fail-on-skipped "${suite[@]}" "$@"
