#!/usr/bin/env bash
# Creates a WordPress site in $WP_DIR with a plugin for SatisPress to serve, and starts it at $WP_URL.
# WordPress is only downloaded if it isn't there yet.
set -euo pipefail

ci_directory=$(cd "$(dirname "$0")" && pwd)

mkdir -p "$WP_DIR"
cd "$WP_DIR"

if [ ! -f wp-load.php ]; then
  wp core download
fi

if [ ! -f wp-config.php ]; then
  # A Composer install's autoloader is above the WordPress directory, like in Bedrock.
  wp config create --dbname="$DB_NAME" --dbuser=root --dbpass=root --dbhost=127.0.0.1 --skip-check --extra-php <<'PHP'
if (is_readable(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
}
PHP
  wp config set WP_DEBUG true --raw
  wp config set WP_DEBUG_LOG true --raw
  wp config set WP_DEBUG_DISPLAY false --raw
fi

wp core install --url="$WP_URL" --title='SatisPress CI' --admin_user=admin --admin_password=password \
  --admin_email=ci@example.com --skip-email
wp option update permalink_structure '/%postname%/'

mkdir -p wp-content/plugins
cp -r "$ci_directory/../fixtures/wp-content/plugins/basic" wp-content/plugins/

# The health check sends a request to the same site, so the server needs more than one worker.
address=${WP_URL#*//}
PHP_CLI_SERVER_WORKERS=4 nohup wp server --host="${address%:*}" --port="${address#*:}" > /tmp/wp-server.log 2>&1 &

for _ in $(seq 1 20); do curl --silent --output /dev/null "$WP_URL" && exit 0; sleep 0.5; done
echo "::error::The web server did not start."
exit 1
