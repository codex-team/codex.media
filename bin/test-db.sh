#!/usr/bin/env bash
#
# Prepare a local MySQL test database for integration tests.
#
# Starts a throwaway MySQL 5.7 container (matching production), waits for it
# to become ready, creates the `codexmedia_test` database and loads the
# consolidated schema from www/migrations/!_codex-media.sql.
#
# After it finishes, run:
#   TEST_DB_HOST=127.0.0.1 TEST_DB_PORT=3307 TEST_DB_USER=root \
#   TEST_DB_PASSWORD=secret TEST_DB_NAME=codexmedia_test bin/test.sh integration
#
# The container is named codex-media-test-db; re-running reuses it.
# Stop it with: docker stop codex-media-test-db
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONTAINER="codex-media-test-db"
DB_NAME="codexmedia_test"
DB_USER="root"
DB_PASSWORD="secret"
HOST_PORT="${TEST_DB_PORT:-3307}"
SCHEMA="$ROOT/www/migrations/!_codex-media.sql"

if ! docker info >/dev/null 2>&1; then
    echo "Docker is not running." >&2
    exit 1
fi

if [ -n "$(docker ps -q -f name="^${CONTAINER}$")" ]; then
    echo "Container $CONTAINER is already running."
elif [ -n "$(docker ps -aq -f name="^${CONTAINER}$")" ]; then
    echo "Starting existing container $CONTAINER ..."
    docker start "$CONTAINER" >/dev/null
else
    echo "Creating container $CONTAINER (mysql:5.7) ..."
    docker run -d --name "$CONTAINER" \
        -e MYSQL_ROOT_PASSWORD="$DB_PASSWORD" \
        -e MYSQL_DATABASE="$DB_NAME" \
        -p "127.0.0.1:${HOST_PORT}:3306" \
        mysql:5.7 >/dev/null
fi

echo "Waiting for MySQL to accept connections ..."
for i in $(seq 1 60); do
    if docker exec "$CONTAINER" mysqladmin ping -uroot -p"$DB_PASSWORD" --silent >/dev/null 2>&1; then
        break
    fi
    if [ "$i" -eq 60 ]; then
        echo "MySQL did not become ready in time." >&2
        exit 1
    fi
    sleep 1
done

echo "Loading schema from $(basename "$SCHEMA") ..."
docker exec -i "$CONTAINER" mysql -uroot -p"$DB_PASSWORD" "$DB_NAME" < "$SCHEMA"

echo ""
echo "Test database ready. Run integration tests with:"
echo "  TEST_DB_HOST=127.0.0.1 TEST_DB_PORT=${HOST_PORT} TEST_DB_USER=${DB_USER} \\"
echo "  TEST_DB_PASSWORD=${DB_PASSWORD} TEST_DB_NAME=${DB_NAME} bin/test.sh integration"