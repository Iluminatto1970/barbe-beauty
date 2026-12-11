#!/usr/bin/env bash
# ============================================================
# Envia a pasta local para o app Beauty na VPS.
#
#   bash ops/push.sh --seco    compara sem enviar arquivos
#   bash ops/push.sh           envia so os arquivos novos e alterados
#
# A lista de arquivos vem do git (versionados + novos fora do
# .gitignore), sem ops/. Por isso .env, .git/, node_modules,
# Thumbs.db e *.zip nunca vao para o servidor.
# A comparacao e por md5 dos dois lados: nada trafega ate saber o
# que mudou. O push sobrescreve e NAO apaga nada no servidor.
# ============================================================
set -euo pipefail

cd "$(dirname "$0")/.."

SERVIDOR="${SERVIDOR:-root@37.27.213.38}"
REMOTO="${REMOTO:-/var/www/beauty}"
DONO="${DONO:-deploy:deploy}"

if ! git rev-parse --git-dir >/dev/null 2>&1; then
    echo "erro: esta pasta nao e um repositorio git" >&2
    exit 1
fi

tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT

# Todos os arquivos do projeto, terminados em NUL.
git ls-files -z --cached --others --exclude-standard -- . ':!ops' > "$tmp/lista"

# "hash<TAB>caminho". O md5sum do Git Bash escreve "hash *caminho" e o do
# Linux escreve "hash  ./caminho".
hash_tab() {
    sed -E 's/^([0-9a-f]{32}) [ *](.*)$/\1\t\2/; s|^([0-9a-f]{32})\t\./|\1\t|'
}

# Compara as duas arvores por hash. Saida em "$tmp/diff":
#   M<TAB>caminho  = hash diferente
#   A<TAB>caminho  = so no local (o push envia)
# e o total de arquivos so no servidor em "$tmp/so_servidor".
comparar() {
    xargs -0 md5sum < "$tmp/lista" | hash_tab > "$tmp/local"
    ssh "$SERVIDOR" "cd '$REMOTO' && find . -type f -print0 | xargs -0 md5sum" \
        | hash_tab > "$tmp/remoto"

    awk -F'\t' -v cnt="$tmp/so_servidor" '
        FNR == NR { aqui[$2] = $1; next }
        ($2 in aqui) {
            if (aqui[$2] != $1) print "M\t" $2
            delete aqui[$2]
            next
        }
        { so++ }
        END {
            for (p in aqui) print "A\t" p
            print so + 0 > cnt
        }
    ' "$tmp/local" "$tmp/remoto" > "$tmp/diff"
}

# Caminhos do diff em NUL, opcionalmente so de uma pasta (ex: images/).
enviar_nul() {
    cut -f2- "$tmp/diff" | { if [ $# -gt 0 ]; then grep "^$1" || true; else cat; fi; } | tr '\n' '\0'
}

total_mudou() {
    wc -l < "$tmp/diff" | tr -d ' '
}

comparar
mudou=$(total_mudou)
so_servidor=$(cat "$tmp/so_servidor")

if [ "${1:-}" = "--seco" ] || [ "${1:-}" = "-n" ]; then
    echo "Comparando com $SERVIDOR:$REMOTO (so hash, sem enviar arquivos)..."
    if [ "$mudou" -eq 0 ]; then
        echo "Tudo igual. Nada a enviar."
    else
        m=$(grep -c '^M' "$tmp/diff" || true)
        a=$(grep -c '^A' "$tmp/diff" || true)
        echo "$m modificados, $a novos no local, $so_servidor so no servidor"
        cut -f2- "$tmp/diff" | head -40 | sed 's/^/  /'
        if [ "$mudou" -gt 40 ]; then echo "  ... lista cortada"; fi
    fi
    exit 0
fi

if [ "$mudou" -eq 0 ]; then
    echo "Tudo igual. Nada a enviar. ($so_servidor arquivos so no servidor ficam como estao)"
    exit 0
fi

echo "Enviando $mudou arquivo(s) para $SERVIDOR:$REMOTO ..."
enviar_nul | tar --null -T - -czf - | ssh "$SERVIDOR" "tar -xzf - -C '$REMOTO'"

# A extracao guarda o uid do Windows (--owner so vale na criacao do tar).
# Aqui so os arquivos enviados passam a pertencer ao dono da aplicacao.
enviar_nul | ssh "$SERVIDOR" "cd '$REMOTO' && xargs -0 -r chown $DONO"

# O painel grava upload como www-data em images/. O arquivo reescrito nasce
# 644 e o mask da ACL cai; 664 devolve a escrita ao www-data. So roda quando
# alguma imagem mudou.
if cut -f2- "$tmp/diff" | grep -q '^images/'; then
    enviar_nul images/ | ssh "$SERVIDOR" "cd '$REMOTO' && xargs -0 -r chmod 664"
fi

echo "push ok"
