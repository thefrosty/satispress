#!/usr/bin/env bash
# Builds build/satispress.zip from the last commit: the files Composer installs (see .gitattributes), and the
# production dependencies. This replaces the development dependencies in vendor/.
set -euo pipefail

cd "$(dirname "$0")/../.."

composer update --no-dev --optimize-autoloader --no-interaction --no-progress

# The files are in a directory, because that's what the plugin's directory is named after. Without one, WP-CLI installs
# a zip file in a directory with a random name.
mkdir -p build/satispress
git archive HEAD | tar -x -C build/satispress
cp -R vendor build/satispress/

cd build
zip -q -X -r satispress.zip satispress -x '*/.*' '*.dist' '*.neon' '*.xml'

echo "Built build/satispress.zip"
