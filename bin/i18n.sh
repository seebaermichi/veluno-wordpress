#!/usr/bin/env bash
#
# Translations in languages/.
#
#   bin/i18n.sh          extract the strings into veluno.pot, merge them into the de_DE
#                        .po, write the de_DE_formal copy of it, compile the .mo files and
#                        the .json files for the block editor
#   bin/i18n.sh --check  change nothing; fail when the .pot is stale, a .po names another
#                        version than the .pot, or a de_DE entry is untranslated or fuzzy
#
# German is written once, in the de_DE .po, without addressing the reader ("du"/"Sie"),
# so the same text serves de_DE and de_DE_formal. WordPress has no locale fallback, so
# the de_DE_formal files are a generated copy; edit the de_DE .po and run this script.
#
# Runs wp-cli's i18n commands with a pinned wp-cli: a `wp` on PATH when it is exactly
# that version, otherwise the phar fetched into .cache/ (gitignored), checksum verified.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

WP_CLI_VERSION="3.0.1"
WP_CLI_SHA512="1483f4d6e463633adf961044b8dee3d231e74a5b44351cc37705ae42d48314262bd8f026218347211fab8b515d270f678d9665b97359de90c050403c70b6b66d"
WP_CLI_PHAR="$ROOT/.cache/wp-cli-$WP_CLI_VERSION.phar"

DOMAIN="veluno"
LANG_DIR="languages"
POT="$LANG_DIR/$DOMAIN.pot"
PO="$LANG_DIR/$DOMAIN-de_DE.po"
FORMAL_PO="$LANG_DIR/$DOMAIN-de_DE_formal.po"
EXCLUDE=".cache,.wordpress-org,bin,dist,tools,node_modules"

CHECK=false
case "${1:-}" in
    "") ;;
    --check) CHECK=true ;;
    *)
        echo "Usage: bin/i18n.sh [--check]" >&2
        exit 2
        ;;
esac

sha512_of() {
    if command -v sha512sum >/dev/null 2>&1; then
        sha512sum "$1" | awk '{print $1}'
    else
        shasum -a 512 "$1" | awk '{print $1}'
    fi
}

if command -v wp >/dev/null 2>&1 && [ "$(wp --version 2>/dev/null)" = "WP-CLI $WP_CLI_VERSION" ]; then
    WP=(wp)
else
    if [ ! -f "$WP_CLI_PHAR" ] || [ "$(sha512_of "$WP_CLI_PHAR")" != "$WP_CLI_SHA512" ]; then
        echo "==> Fetching wp-cli $WP_CLI_VERSION into .cache/" >&2
        mkdir -p "$ROOT/.cache"
        curl -fsSL -o "$WP_CLI_PHAR.part" \
            "https://github.com/wp-cli/wp-cli/releases/download/v$WP_CLI_VERSION/wp-cli-$WP_CLI_VERSION.phar"
        if [ "$(sha512_of "$WP_CLI_PHAR.part")" != "$WP_CLI_SHA512" ]; then
            rm -f "$WP_CLI_PHAR.part"
            echo "The downloaded wp-cli $WP_CLI_VERSION does not match its pinned checksum." >&2
            exit 1
        fi
        mv "$WP_CLI_PHAR.part" "$WP_CLI_PHAR"
    fi
    WP=(php "$WP_CLI_PHAR")
fi

make_pot() {
    "${WP[@]}" i18n make-pot . "$1" --slug="$DOMAIN" --domain="$DOMAIN" --exclude="$EXCLUDE" --quiet
}

# A .pot or .po without the date lines wp-cli rewrites on every run.
stable() {
    grep -v -e '^"POT-Creation-Date: ' -e '^"PO-Revision-Date: ' "$1"
}

# The header line with the plugin's name and version.
version_line() {
    grep -m 1 '^"Project-Id-Version: ' "$1" || true
}

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

if ! $CHECK; then
    make_pot "$TMP/new.pot"
    if [ ! -f "$POT" ] || ! diff -q <(stable "$TMP/new.pot") <(stable "$POT") >/dev/null; then
        mv "$TMP/new.pot" "$POT"
    fi
    "${WP[@]}" i18n update-po "$POT" "$PO" --quiet
    # update-po keeps the .po's own header, so the version is carried over here.
    awk 'NR == FNR { if (/^"Project-Id-Version: /) line = $0; next }
         /^"Project-Id-Version: / { print line; next }
         { print }' "$POT" "$PO" >"$TMP/version.po"
    cat "$TMP/version.po" >"$PO"
    sed 's/^"Language: de_DE\\n"$/"Language: de_DE_formal\\n"/' "$PO" >"$FORMAL_PO"
    rm -f "$LANG_DIR"/*.mo "$LANG_DIR"/*.json
    "${WP[@]}" i18n make-mo "$LANG_DIR" --quiet
    "${WP[@]}" i18n make-json "$LANG_DIR" --quiet
fi

FAILED=false

make_pot "$TMP/check.pot"
if ! diff -u <(stable "$POT") <(stable "$TMP/check.pot") >"$TMP/pot.diff"; then
    echo "$POT is stale; run bin/i18n.sh:" >&2
    cat "$TMP/pot.diff" >&2
    FAILED=true
fi

for file in "$PO" "$FORMAL_PO"; do
    if [ "$(version_line "$file")" != "$(version_line "$POT")" ]; then
        echo "$file names another version than $POT; run bin/i18n.sh:" >&2
        echo "  $(version_line "$file")" >&2
        echo "  $(version_line "$POT")" >&2
        FAILED=true
    fi
done

STATS="$(LC_ALL=C msgfmt --check --statistics -o /dev/null "$PO" 2>&1)"
if echo "$STATS" | grep -q -e 'untranslated' -e 'fuzzy'; then
    echo "$PO is incomplete: $STATS" >&2
    FAILED=true
fi

if $FAILED; then
    exit 1
fi

echo "==> $LANG_DIR/ is current: $STATS"
