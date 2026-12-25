#!/usr/bin/env bash
#
# Builds what wordpress.org gets: the folder dist/veluno/ and dist/veluno-<version>.zip.
# There is no compile step; the build only leaves out what is not part of the plugin
# (this script, the directory assets, tools, git files).
#
#   bin/build.sh
#
# Fails when the version differs between veluno.php (header and VELUNO_VERSION),
# readme.txt (Stable tag) and the block (block.json, index.asset.php), or when the
# translations are stale.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

SHIPPED=(veluno.php uninstall.php readme.txt LICENSE includes blocks assets languages)

header="$(grep -E '^ \* Version: +[0-9]+\.[0-9]+\.[0-9]+$' veluno.php | awk '{print $NF}')"
constant="$(grep -oE "^define\( 'VELUNO_VERSION', '[0-9]+\.[0-9]+\.[0-9]+' \);$" veluno.php | grep -oE '[0-9]+\.[0-9]+\.[0-9]+')"
stable="$(grep -E '^Stable tag: [0-9]+\.[0-9]+\.[0-9]+$' readme.txt | awk '{print $3}')"
block="$(grep -oE '"version": "[0-9]+\.[0-9]+\.[0-9]+"' blocks/booking/block.json | grep -oE '[0-9]+\.[0-9]+\.[0-9]+')"
asset="$(grep -oE "'version' +=> '[0-9]+\.[0-9]+\.[0-9]+'" blocks/booking/index.asset.php | grep -oE '[0-9]+\.[0-9]+\.[0-9]+')"

for found in "$constant" "$stable" "$block" "$asset"; do
    if [ -z "$header" ] || [ "$found" != "$header" ]; then
        echo "Versions differ: header '$header', VELUNO_VERSION '$constant', Stable tag '$stable', block.json '$block', index.asset.php '$asset'." >&2
        exit 1
    fi
done

bin/i18n.sh --check

rm -rf dist
mkdir -p dist/veluno
for path in "${SHIPPED[@]}"; do
    cp -R "$path" dist/veluno/
done
find dist/veluno -name '.DS_Store' -delete

(cd dist && zip -qr "veluno-$header.zip" veluno)

echo "==> dist/veluno/ and dist/veluno-$header.zip ($(du -h "dist/veluno-$header.zip" | awk '{print $1}'))"
