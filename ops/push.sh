#!/usr/bin/env bash
# ============================================================
# Envia esta pasta local para o app Beauty na VPS.
# Uso:  bash ops/push.sh            (envia tudo)
#       bash ops/push.sh --seco     (so mostra o que mudaria)
# Nao envia .git nem a pasta ops/. O dono dos arquivos no
# servidor fica deploy:deploy.
# ============================================================
set -euo pipefail

cd "$(dirname "$0")/.."

SERVIDOR="${SERVIDOR:-root@37.27.213.38}"
REMOTO="${REMOTO:-/var/www/beauty}"
DONO="${DONO:-deploy:deploy}"

if [ "${1:-}" = "--seco" ]; then
    echo "Arquivos que diferem do servidor:"
    diff <(find . -path ./.git -prune -o -path ./ops -prune -o -type f -print | sed 's|^\./||' | sort) \
         <(ssh "$SERVIDOR" "cd '$REMOTO' && find . -type f -print" | sed 's|^\./||' | sort) || true
    tar -czf - --exclude=.git --exclude=ops . \
        | ssh "$SERVIDOR" "mkdir -p /tmp/beauty-push && tar -xzf - -C /tmp/beauty-push && diff -rq /tmp/beauty-push '$REMOTO' | head -50; rm -rf /tmp/beauty-push"
    exit 0
fi

tar -czf - --exclude=.git --exclude=ops . \
    | ssh "$SERVIDOR" "tar --owner=${DONO%%:*} --group=${DONO##*:} -xzf - -C '$REMOTO'"

echo "push ok: $(pwd) -> $SERVIDOR:$REMOTO"
