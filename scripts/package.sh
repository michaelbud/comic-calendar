#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 1 ]]; then
    printf 'Usage: %s /path/to/comic-calendar.zip\n' "$0" >&2
    exit 2
fi

repo="$(cd "$(dirname "$0")/.." && pwd)"
git -C "$repo" archive --format=zip --prefix=comic-calendar/ HEAD \
    comic-calendar.php uninstall.php LICENSE README.md CHANGELOG.md admin includes assets docs > "$1"
unzip -tq "$1"
