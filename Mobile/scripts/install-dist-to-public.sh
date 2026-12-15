#!/usr/bin/env bash
# วาง dist ลง Laravel public (รันบน Linux server)
# ใช้: bash scripts/install-dist-to-public.sh [public_dir] [dist_dir]
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PUBLIC="${1:-$ROOT/../docker-php-server/project/public}"
DIST="${2:-$ROOT/dist}"

if [ ! -f "$DIST/index.html" ]; then
  echo "ไม่พบ $DIST/index.html" >&2
  exit 1
fi

mkdir -p "$PUBLIC/mobile/assets" "$PUBLIC/assets"
cp -f "$DIST/index.html" "$PUBLIC/index.html"
cp -a "$DIST/assets/." "$PUBLIC/mobile/assets/"
cp -a "$DIST/assets/." "$PUBLIC/assets/"

JS=$(grep -o 'index-[^"]*\.js' "$PUBLIC/index.html" | head -1 || true)
CSS=$(grep -o 'index-[^"]*\.css' "$PUBLIC/index.html" | head -1 || true)
if [ -n "$JS" ]; then
  find "$PUBLIC/mobile/assets" -maxdepth 1 -name 'index-*.js' ! -name "$JS" -delete 2>/dev/null || true
  find "$PUBLIC/assets" -maxdepth 1 -name 'index-*.js' ! -name "$JS" -delete 2>/dev/null || true
fi
if [ -n "$CSS" ]; then
  find "$PUBLIC/mobile/assets" -maxdepth 1 -name 'index-*.css' ! -name "$CSS" -delete 2>/dev/null || true
  find "$PUBLIC/assets" -maxdepth 1 -name 'index-*.css' ! -name "$CSS" -delete 2>/dev/null || true
fi

echo "OK: $PUBLIC/index.html"
echo "OK: $PUBLIC/mobile/assets/ และ $PUBLIC/assets/"
grep -o 'src="/[^"]*assets/index-[^"]*"' "$PUBLIC/index.html" | head -1 || true