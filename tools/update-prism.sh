#!/usr/bin/env bash
# Refresh the vendored Prism files in includes/prism from the official npm package.
# Usage: tools/update-prism.sh [version]      (default: 1.30.0)
# Needs: node/npm and tar. Run from anywhere; it rewrites includes/prism completely.
set -euo pipefail

VERSION="${1:-1.30.0}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$ROOT/includes/prism"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

( cd "$TMP" && npm pack "prismjs@$VERSION" --silent >/dev/null && tar xzf prismjs-*.tgz )
SRC="$TMP/package"

THEMES="prism prism-coy prism-dark prism-funky prism-okaidia prism-solarizedlight prism-tomorrow prism-twilight"
# Plugins the build in includes/aphph-build.php can use (toolbar is required by show-language)
PLUGINS="autolinker file-highlight line-highlight line-numbers show-invisibles show-language toolbar"

rm -rf "$DEST"
mkdir -p "$DEST/components" "$DEST/themes" "$DEST/plugins"

cp "$SRC"/components/*.min.js "$DEST/components/"
cp "$SRC/components.json" "$SRC/LICENSE" "$DEST/"
for t in $THEMES; do cp "$SRC/themes/$t.css" "$DEST/themes/"; done
for p in $PLUGINS; do
	mkdir -p "$DEST/plugins/$p"
	cp "$SRC/plugins/$p/prism-$p.min.js" "$DEST/plugins/$p/"
	[ -f "$SRC/plugins/$p/prism-$p.css" ] && cp "$SRC/plugins/$p/prism-$p.css" "$DEST/plugins/$p/"
done
echo "$VERSION" > "$DEST/VERSION"
echo "Vendored Prism $VERSION into $DEST ($(ls "$DEST/components" | wc -l) component files)"
