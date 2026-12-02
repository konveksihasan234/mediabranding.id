#!/bin/bash
# Memasang blok aturan MBI ke .htaccess docroot TANPA menimpa isi lain (mis. handler PHP dari cPanel).
set -e
DIR="${1%/}"
SRC="$(cd "$(dirname "$0")/.." && pwd)/htaccess.mbi"
DEST="$DIR/.htaccess"
[ -f "$SRC" ] || { echo "htaccess.mbi tidak ditemukan"; exit 1; }
touch "$DEST"
[ -f "$DEST.bak-mbi" ] || cp "$DEST" "$DEST.bak-mbi"
awk 'BEGIN{b=0} /# BEGIN MBI/{skip=1} !skip{ if($0==""){b++} else {for(;b>0;b--)print ""; print} } /# END MBI/{skip=0}' "$DEST" > "$DEST.tmp"
printf '\n' >> "$DEST.tmp"
cat "$SRC" >> "$DEST.tmp"
mv "$DEST.tmp" "$DEST"
