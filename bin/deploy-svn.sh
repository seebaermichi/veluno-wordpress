#!/usr/bin/env bash
#
# Delivers a built version to the plugin's SVN repository on wordpress.org.
# Works only after wordpress.org has approved the plugin and created the repository.
#
#   bin/deploy-svn.sh            stage everything and show what would be committed
#   bin/deploy-svn.sh --commit   the same, then commit after a confirmation
#
# What goes where:
#   dist/veluno/      -> trunk/ and tags/<version>/   (run bin/build.sh first)
#   .wordpress-org/   -> assets/                       (icon, banners, screenshots)
#
# SVN_USERNAME names the wordpress.org account (default: the one in readme.txt under
# "Contributors"). svn asks for the password itself: it is the "SVN password" from the
# account's profile on wordpress.org, not the login password.
#
# A tag that already exists is never overwritten: raise the version instead.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

SLUG="veluno"
SVN_URL="https://plugins.svn.wordpress.org/$SLUG"

COMMIT=false
case "${1:-}" in
    "") ;;
    --commit) COMMIT=true ;;
    *)
        echo "Usage: bin/deploy-svn.sh [--commit]" >&2
        exit 2
        ;;
esac

for tool in svn rsync; do
    if ! command -v "$tool" >/dev/null 2>&1; then
        echo "$tool is missing (macOS: brew install subversion)." >&2
        exit 1
    fi
done

VERSION="$(grep -E '^ \* Version: +[0-9]+\.[0-9]+\.[0-9]+$' veluno.php | awk '{print $NF}')"
BUILT="$(grep -E '^ \* Version: +[0-9]+\.[0-9]+\.[0-9]+$' dist/$SLUG/veluno.php 2>/dev/null | awk '{print $NF}' || true)"

if [ -z "$VERSION" ] || [ "$VERSION" != "$BUILT" ]; then
    echo "dist/$SLUG/ is missing or not version '$VERSION'; run bin/build.sh first." >&2
    exit 1
fi

if [ -n "$(git status --porcelain)" ]; then
    echo "The working tree has uncommitted changes; commit them and build again." >&2
    exit 1
fi

USERNAME="${SVN_USERNAME:-$(grep -E '^Contributors: ' readme.txt | sed 's/^Contributors: *//; s/,.*//')}"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

echo "==> Checking out $SVN_URL"
svn checkout --quiet --depth immediates "$SVN_URL" "$WORK/svn"
cd "$WORK/svn"
svn update --quiet --set-depth infinity trunk assets
svn update --quiet --set-depth immediates tags

if [ -d "tags/$VERSION" ]; then
    echo "tags/$VERSION exists already. Raise the version; a released tag is never changed." >&2
    exit 1
fi

rsync -a --delete "$ROOT/dist/$SLUG/" trunk/
rsync -a --delete --exclude '.DS_Store' "$ROOT/.wordpress-org/" assets/

# Tell svn about added and removed files.
svn status | awk '/^\?/ {print $2}' | while read -r path; do svn add --quiet "$path"; done
svn status | awk '/^!/ {print $2}' | while read -r path; do svn delete --quiet "$path"; done

svn copy --quiet trunk "tags/$VERSION"

# Without the type, browsers download the images instead of showing them.
find assets -name '*.png' -exec svn propset --quiet svn:mime-type image/png {} +
find assets -name '*.svg' -exec svn propset --quiet svn:mime-type image/svg+xml {} +

echo "==> Staged for $SLUG $VERSION:"
svn status

if ! $COMMIT; then
    echo "==> Nothing committed. Run bin/deploy-svn.sh --commit to deliver."
    exit 0
fi

read -r -p "Commit version $VERSION to wordpress.org as '$USERNAME'? [y/N] " answer
if [ "$answer" != "y" ] && [ "$answer" != "Y" ]; then
    echo "Stopped; nothing committed."
    exit 0
fi

svn commit --username "$USERNAME" -m "Release $VERSION"
echo "==> Delivered $SLUG $VERSION."
