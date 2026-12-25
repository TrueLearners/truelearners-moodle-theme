#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/.."
python3 scripts/package.py "${1:-dist}"
