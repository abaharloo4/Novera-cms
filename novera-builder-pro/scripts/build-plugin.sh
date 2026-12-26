#!/usr/bin/env bash
# Build Novera Builder Pro Plugin ZIP
# Usage: ./scripts/build-plugin.sh <version>

set -euo pipefail

VERSION="${1:-1.0.0}"
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STAGE_DIR="/tmp/novera-builder-pro-${VERSION}"
ZIP_NAME="novera-builder-pro-v${VERSION}.zip"

rm -rf "$STAGE_DIR"
mkdir -p "$STAGE_DIR"

if [ -f "$PLUGIN_DIR/package.json" ]; then
    cd "$PLUGIN_DIR"
    npm ci
    npm run build
fi

rsync -a \
    --exclude='.git' \
    --exclude='.github' \
    --exclude='node_modules' \
    --exclude='vendor' \
    --exclude='tests' \
    --exclude='scripts' \
    --exclude='phpstan.neon' \
    --exclude='phpunit.xml' \
    "$PLUGIN_DIR/" "$STAGE_DIR/"

cd /tmp
rm -f "$PLUGIN_DIR/$ZIP_NAME"
zip -r "$PLUGIN_DIR/$ZIP_NAME" "novera-builder-pro-${VERSION}/"
rm -rf "$STAGE_DIR"

echo "Built plugin ZIP: $PLUGIN_DIR/$ZIP_NAME"
