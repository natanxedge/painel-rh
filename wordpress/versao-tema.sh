#!/usr/bin/env bash
# Troca a versão do tema Fang, gera o CSS e cria o .zip com a versão no nome.
# Uso: wordpress/versao-tema.sh 1.1.0 [pasta-de-saída]
set -euo pipefail
NOVA="${1:?Informe a versão, ex.: 1.1.0}"
[[ "$NOVA" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Versão inválida: $NOVA (use X.Y.Z)"; exit 1; }
DIR="$(cd "$(dirname "$0")" && pwd)"
SAIDA="${2:-$DIR}"
T="$DIR/fang"

sed -i -E "s/^(Version: +).*/\1$NOVA/" "$T/style.css"
grep -q "^## $NOVA " "$T/CHANGELOG.md" || echo "Atenção: falta a seção '## $NOVA' em fang/CHANGELOG.md"

if [ -d "$T/node_modules" ] || command -v npm >/dev/null; then
    (cd "$T" && { [ -d node_modules ] || npm install --silent; } && npm run -s build)
fi

mkdir -p "$SAIDA"
ZIP="$SAIDA/fang-$NOVA.zip"
rm -f "$ZIP"
(cd "$DIR" && zip -qr "$ZIP" fang -x 'fang/node_modules/*' -x 'fang/package-lock.json' -x 'fang/.gitignore' -x '*.DS_Store')
echo "Versão $NOVA aplicada. Pacote: $ZIP"
