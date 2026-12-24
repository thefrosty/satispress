#!/usr/bin/env bash
# Installs a plugin from the site at $WP_URL with Composer, using the API key in $1.
set -euo pipefail

key=$1
host=${WP_URL#*//}

expect() {
  local status
  status=$(curl --silent --output /dev/null --write-out '%{http_code}' "${@:3}" "$WP_URL$2")
  if [ "$status" != "$1" ]; then
    echo "::error::$2 returned $status instead of $1."
    exit 1
  fi
  echo "$2: $status"
}

expect 401 /satispress/packages.json
expect 401 /satispress/packages.json --user "wrong:satispress"
expect 200 /satispress/packages.json --user "$key:satispress"
expect 200 /satispress/p2/satispress/basic.json --user "$key:satispress"
expect 404 /satispress/p2/satispress/basic~dev.json --user "$key:satispress"
expect 404 /satispress/p2/satispress/missing.json --user "$key:satispress"

project=$(mktemp -d)
cd "$project"
cat > composer.json <<JSON
{
  "repositories": {"satispress": {"type": "composer", "url": "$WP_URL/satispress/"}},
  "require": {"composer/installers": "^2.0", "satispress/basic": "*"},
  "config": {"allow-plugins": {"composer/installers": true}, "secure-http": false}
}
JSON
export COMPOSER_AUTH="{\"http-basic\": {\"$host\": {\"username\": \"$key\", \"password\": \"satispress\"}}}"
composer update --no-interaction --no-progress --no-cache
test -f wp-content/plugins/basic/basic.php
