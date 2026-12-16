#!/usr/bin/env bash
# Troca a versão do plugin em todos os lugares e gera o .zip com a versão no nome.
# Uso: wordpress/versao.sh 1.2.0 [pasta-de-saída]
set -euo pipefail
NOVA="${1:?Informe a versão, ex.: 1.2.0}"
[[ "$NOVA" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Versão inválida: $NOVA (use X.Y.Z)"; exit 1; }
DIR="$(cd "$(dirname "$0")" && pwd)"
SAIDA="${2:-$DIR}"
P="$DIR/painel-rh"

sed -i -E "s/^( \* Version: +).*/\1$NOVA/" "$P/painel-rh.php"
sed -i -E "s/define\('PAINEL_RH_VERSAO', '[^']*'\)/define('PAINEL_RH_VERSAO', '$NOVA')/" "$P/painel-rh.php"
sed -i -E "s/^Stable tag: .*/Stable tag: $NOVA/" "$P/readme.txt"
grep -q "^## $NOVA " "$P/CHANGELOG.md" || echo "Atenção: falta a seção '## $NOVA' em painel-rh/CHANGELOG.md"

mkdir -p "$SAIDA"
ZIP="$SAIDA/painel-rh-$NOVA.zip"
rm -f "$ZIP"
(cd "$DIR" && zip -qr "$ZIP" painel-rh -x '*.DS_Store')
echo "Versão $NOVA aplicada. Pacote: $ZIP"
