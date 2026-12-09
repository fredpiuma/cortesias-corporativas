#!/usr/bin/env bash
# Gera dist/cortesias-corporativas.zip a partir dos arquivos da pasta (inclusive alterações não commitadas).
set -euo pipefail

SLUG=cortesias-corporativas
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
cd "$RAIZ"

VERSAO="$(sed -n 's/^ \* Version: *//p' "$SLUG.php" | head -1 | tr -d '\r ')"
CONST="$(sed -n "s/.*define( 'CORTESIAS_VERSION', '\([^']*\)'.*/\1/p" "$SLUG.php" | head -1)"
[ "$VERSAO" = "$CONST" ] || { echo "Versão do cabeçalho ($VERSAO) difere da constante ($CONST)." >&2; exit 1; }

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$TMP/$SLUG" dist

rsync -a \
  --exclude='.git' --exclude='.gitignore' --exclude='.gitattributes' --exclude='dist' --exclude='tools' \
  --exclude='AGENTS.md' --exclude='CLAUDE.md' --exclude='README.md' --exclude='CHANGELOG.md' \
  --exclude='composer.lock' --exclude='*.zip' --exclude='.DS_Store' \
  ./ "$TMP/$SLUG/"

rm -f "dist/$SLUG.zip" "dist/$SLUG-$VERSAO.zip"
(cd "$TMP" && zip -qr "$RAIZ/dist/$SLUG-$VERSAO.zip" "$SLUG")
cp "dist/$SLUG-$VERSAO.zip" "dist/$SLUG.zip"

# Confere o conteúdo (unzip -Z1 lista só os nomes)
LISTA="$(unzip -Z1 "dist/$SLUG.zip")"
echo "$LISTA" | grep -qx "$SLUG/$SLUG.php" || { echo "Arquivo principal ausente no zip." >&2; exit 1; }
echo "$LISTA" | grep -qx "$SLUG/vendor/autoload.php" || { echo "vendor/ ausente no zip." >&2; exit 1; }
if echo "$LISTA" | grep -v "^$SLUG/" | grep -q .; then echo "Há arquivos fora de $SLUG/." >&2; exit 1; fi
if echo "$LISTA" | grep -E "^$SLUG/(\.git|dist/|tools/|AGENTS|CLAUDE|README|CHANGELOG)" ; then echo "Arquivos de desenvolvimento no zip." >&2; exit 1; fi

echo "OK: dist/$SLUG.zip (versão $VERSAO, $(echo "$LISTA" | wc -l) entradas)"
