#!/usr/bin/env bash
# Multi-database test runner for Novera Core
# Usage: ./tests/run-multi-db.sh [mysql|mariadb|pgsql|all]

set -euo pipefail

CORE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB_TARGET="${1:-all}"

run_tests() {
    local db="$1"
    local config=""

    case "$db" in
        mysql)
            config="phpunit.mysql.xml"
            export DB_PORT=3307
            ;;
        mariadb)
            config="phpunit.mysql.xml"
            export DB_PORT=3308
            ;;
        pgsql|postgres)
            config="phpunit.pgsql.xml"
            export DB_PORT=5433
            ;;
        *)
            echo "Unknown database: $db"
            exit 1
            ;;
    esac

    echo "========================================"
    echo "Running tests on $db ($config)"
    echo "========================================"

    cd "$CORE_DIR"

    # Run migrations
    php artisan migrate --force --env=testing --database="$db" 2>/dev/null || true

    # Run tests
    vendor/bin/pest -c "$config"

    echo ""
    echo "✓ $db tests completed"
}

if [ "$DB_TARGET" = "all" ]; then
    for db in mysql mariadb pgsql; do
        run_tests "$db"
    done
else
    run_tests "$DB_TARGET"
fi

echo ""
echo "========================================"
echo "All multi-database tests completed"
echo "========================================"
