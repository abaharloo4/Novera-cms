#!/usr/bin/env bash
# Build Novera CMS Release ZIP
# Usage: ./deploy/scripts/build-release.sh <version>
#
# Produces: novera-cms-vX.Y.Z.zip containing:
#   - vendor/ (composer install --no-dev --optimize-autoloader)
#   - public/build/ (vite build)
#   - All application source
#   - deploy/ (cpanel shim + .htaccess)
#   - No .env, no node_modules, no .git

set -euo pipefail

VERSION="${1:-$(git describe --tags --always 2>/dev/null || echo '1.0.0')}"
RELEASE_DIR="/tmp/novera-release-${VERSION}"
ZIP_NAME="novera-cms-v${VERSION}.zip"
CORE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

echo "📦 Building Novera CMS release v${VERSION}"

# Clean
rm -rf "$RELEASE_DIR"
mkdir -p "$RELEASE_DIR"

# Copy source (excluding dev artifacts)
rsync -a --delete \
    --exclude='.git' \
    --exclude='.github' \
    --exclude='node_modules' \
    --exclude='vendor' \
    --exclude='.env' \
    --exclude='phpunit.xml' \
    --exclude='phpunit.mysql.xml' \
    --exclude='phpunit.pgsql.xml' \
    --exclude='docker-compose.test.yml' \
    --exclude='tests/run-multi-db.sh' \
    --exclude='storage/*' \
    --exclude='bootstrap/cache/*' \
    "$CORE_DIR/" "$RELEASE_DIR/"

# Ensure runtime directories exist after rsync
mkdir -p \
    "$RELEASE_DIR/storage/app/public" \
    "$RELEASE_DIR/storage/framework/cache/data" \
    "$RELEASE_DIR/storage/framework/sessions" \
    "$RELEASE_DIR/storage/framework/views" \
    "$RELEASE_DIR/storage/logs" \
    "$RELEASE_DIR/bootstrap/cache"

# Install production Composer dependencies
echo "📥 Installing Composer dependencies (production)..."
cd "$RELEASE_DIR"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Build frontend assets
echo "🎨 Building frontend assets..."
cd "$RELEASE_DIR"
if [ -f package.json ]; then
    npm ci
    npm run build
fi

if [ ! -f "$RELEASE_DIR/public/build/manifest.json" ]; then
    echo "❌ Vite build failed: public/build/manifest.json not found." >&2
    exit 1
fi

# Create ZIP
echo "🗜️  Creating release ZIP..."
cd /tmp
rm -f "$CORE_DIR/$ZIP_NAME"
zip -r "$CORE_DIR/$ZIP_NAME" "novera-release-${VERSION}/" -x '*/.git/*' '*/node_modules/*'

# Cleanup
rm -rf "$RELEASE_DIR"

echo "✅ Release ZIP created: $CORE_DIR/$ZIP_NAME"
echo "   Size: $(du -h "$CORE_DIR/$ZIP_NAME" | cut -f1)"
