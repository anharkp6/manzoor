#!/usr/bin/env bash
set -euo pipefail

repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
destination=${1:-"$repo_root/manzoor-portfolio.zip"}
if [[ "$destination" != /* ]]; then
  destination="$PWD/$destination"
fi
cd "$repo_root/wordpress"
zip -FS -r "$destination" manzoor-portfolio
