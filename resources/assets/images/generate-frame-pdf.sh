#!/usr/bin/env bash
# Regenerate seating_card_frame.pdf from seating_card.png. Runs in the Sail "laravel.test"
# container if it's up (matching the app's PHP/mPDF), else a local `php`. No-ops when the
# source is unchanged; pass --force to rebuild anyway.
set -euo pipefail

script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
project_root="$(cd "$script_dir/../../.." && pwd)"
php_rel="resources/assets/images/generate-frame-pdf.php"
out_rel="resources/assets/images/seating_card_frame.pdf"
container="laravel.test"

dc() { docker compose -f "$project_root/docker-compose.yml" "$@"; }

if command -v docker >/dev/null 2>&1 && dc ps --status running "$container" 2>/dev/null | grep -q "$container"; then
    echo "Using Docker container '$container'..."
    dc exec -T "$container" php "$php_rel" "$@"
    # Copy back in case the container isn't sharing the host bind mount.
    dc cp "$container:/var/www/html/$out_rel" "$project_root/$out_rel" 2>/dev/null || true
elif command -v php >/dev/null 2>&1; then
    echo "Docker container not running, using local php..."
    php "$project_root/$php_rel" "$@"
else
    echo "Error: neither the '$container' container nor a local php is available." >&2
    exit 1
fi

echo "Done: $out_rel"
