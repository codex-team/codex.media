#!/usr/bin/env bash
#
# Run codex.media test suites with the PHPUnit PHAR (no composer needed).
#
# Usage:
#   bin/test.sh              # run unit suite (default)
#   bin/test.sh unit
#   bin/test.sh integration  # requires TEST_DB_* env (see bin/test-db.sh)
#   bin/test.sh e2e          # requires E2E_BASE_URL
#   bin/test.sh all          # unit + integration + e2e
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHAR="$ROOT/bin/phpunit.phar"
CONFIG="$ROOT/www/tests/phpunit.xml"
PHAR_URL="https://phar.phpunit.de/phpunit-11.phar"

# Download the PHAR on first use
if [ ! -f "$PHAR" ]; then
    echo "Downloading PHPUnit PHAR to bin/phpunit.phar ..."
    curl -sSL -o "$PHAR" "$PHAR_URL"
fi

SUITE="${1:-unit}"

run_suite() {
    echo ""
    echo "=== Suite: $1 ==="
    php "$PHAR" -c "$CONFIG" --testsuite "$1"
}

case "$SUITE" in
    unit)        run_suite unit ;;
    integration) run_suite integration ;;
    e2e)         run_suite e2e ;;
    all)
        run_suite unit
        run_suite integration
        run_suite e2e
        ;;
    *)
        echo "Unknown suite: $SUITE (expected: unit | integration | e2e | all)" >&2
        exit 2
        ;;
esac