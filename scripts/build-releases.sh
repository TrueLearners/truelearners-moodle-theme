#!/usr/bin/env bash
set -euo pipefail
project_directory="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$project_directory"
npm ci --prefix plugins/local/tlsparks/ui --ignore-scripts
npm run build --prefix plugins/local/tlsparks/ui
node truelearners/tools/build.cjs
python3 scripts/package-features.py
