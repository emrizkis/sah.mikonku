#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
NETWORK_NAME="sah_mikonku_net"
VOLUME_NAME="sah_mikonku_mysql_data"
PHP_IMAGE="localhost/sah-mikonku-php:8.3"

DB_CONTAINER="sah_mikonku_db"
APP_CONTAINER="sah_mikonku_app"
WEB_CONTAINER="sah_mikonku_web"

ensure_network() {
    if ! podman network exists "$NETWORK_NAME"; then
        podman network create "$NETWORK_NAME" >/dev/null
    fi
}

ensure_volume() {
    if ! podman volume exists "$VOLUME_NAME"; then
        podman volume create "$VOLUME_NAME" >/dev/null
    fi
}

cmd_build() {
    echo ">>> Building PHP 8.3 image ($PHP_IMAGE)..."
    podman build -t "$PHP_IMAGE" -f "$PROJECT_DIR/docker/php/Containerfile" "$PROJECT_DIR"
}

cmd_up() {
    ensure_network
    ensure_volume

    if ! podman image exists "$PHP_IMAGE"; then
        cmd_build
    fi

    # 1. Start MySQL 8.0
    if ! podman container exists "$DB_CONTAINER"; then
        echo ">>> Starting MySQL 8.0 ($DB_CONTAINER)..."
        podman run -d \
            --name "$DB_CONTAINER" \
            --network "$NETWORK_NAME" \
            --network-alias db \
            -p 3307:3306 \
            -e MYSQL_DATABASE=sah_mikonku \
            -e MYSQL_USER=mikonku \
            -e MYSQL_PASSWORD=secret \
            -e MYSQL_ROOT_PASSWORD=rootsecret \
            -v "$VOLUME_NAME:/var/lib/mysql" \
            docker.io/library/mysql:8.0 >/dev/null
    else
        podman start "$DB_CONTAINER" >/dev/null
    fi

    echo ">>> Waiting for MySQL to be ready..."
    for i in $(seq 1 40); do
        if podman exec "$DB_CONTAINER" mysqladmin ping -h 127.0.0.1 -uroot -prootsecret --silent >/dev/null 2>&1; then
            echo ">>> MySQL is ready."
            break
        fi
        sleep 2
    done

    # 2. Start PHP 8.3-FPM
    if [ -d "$PROJECT_DIR/storage" ]; then
        chmod -R a+rwX "$PROJECT_DIR/storage" "$PROJECT_DIR/bootstrap/cache" 2>/dev/null || true
    fi
    if ! podman container exists "$APP_CONTAINER"; then
        echo ">>> Starting PHP 8.3-FPM ($APP_CONTAINER)..."
        podman run -d \
            --name "$APP_CONTAINER" \
            --network "$NETWORK_NAME" \
            --network-alias app \
            -v "$PROJECT_DIR:/var/www/html" \
            -w /var/www/html \
            "$PHP_IMAGE" >/dev/null
    else
        podman start "$APP_CONTAINER" >/dev/null
    fi

    # 3. Start Nginx
    if ! podman container exists "$WEB_CONTAINER"; then
        echo ">>> Starting Nginx ($WEB_CONTAINER) on port 8080..."
        podman run -d \
            --name "$WEB_CONTAINER" \
            --network "$NETWORK_NAME" \
            --network-alias web \
            -p 8080:80 \
            -v "$PROJECT_DIR:/var/www/html:ro" \
            -v "$PROJECT_DIR/docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro" \
            docker.io/library/nginx:1.27-alpine >/dev/null
    else
        podman start "$WEB_CONTAINER" >/dev/null
    fi

    echo ""
    echo "============================================================"
    echo "  sah.mikonku dev environment is UP!"
    echo "  Admin Panel : http://mikonku.localhost:8080"
    echo "  Undangan    : http://sah.mikonku.localhost:8080"
    echo "  MySQL Host  : 127.0.0.1:3307 (db: sah_mikonku, user: mikonku)"
    echo "============================================================"
}

cmd_down() {
    echo ">>> Stopping and removing containers..."
    podman rm -f "$WEB_CONTAINER" "$APP_CONTAINER" "$DB_CONTAINER" 2>/dev/null || true
    echo ">>> Done. (Database volume '$VOLUME_NAME' preserved.)"
}

cmd_status() {
    podman ps -a --filter "name=sah_mikonku_"
}

cmd_artisan() {
    podman exec -i "$APP_CONTAINER" php artisan "$@"
}

cmd_composer() {
    podman exec -i "$APP_CONTAINER" composer "$@"
}

cmd_php() {
    podman exec -i "$APP_CONTAINER" php "$@"
}

cmd_npm() {
    podman run --rm -i \
        -v "$PROJECT_DIR:/var/www/html" \
        -w /var/www/html \
        docker.io/library/node:22-alpine npm "$@"
}

cmd_test() {
    podman exec -i "$APP_CONTAINER" php artisan test "$@"
}

cmd_logs() {
    podman logs --tail=100 "${1:-$APP_CONTAINER}"
}

case "${1:-help}" in
    build)    cmd_build ;;
    up)       cmd_up ;;
    down)     cmd_down ;;
    restart)  cmd_down; cmd_up ;;
    status)   cmd_status ;;
    artisan)  shift; cmd_artisan "$@" ;;
    composer) shift; cmd_composer "$@" ;;
    php)      shift; cmd_php "$@" ;;
    npm)      shift; cmd_npm "$@" ;;
    test)     shift; cmd_test "$@" ;;
    logs)     shift; cmd_logs "$@" ;;
    *)
        echo "Usage: $0 {build|up|down|restart|status|artisan|composer|php|npm|test|logs}"
        exit 1
        ;;
esac
