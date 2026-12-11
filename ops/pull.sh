#!/usr/bin/env bash
# ============================================================
# Traz o app Beauty da VPS para esta pasta local.
# Uso:  bash ops/pull.sh
# Cuidado: sobrescreve arquivos locais com os do servidor.
# ============================================================
set -euo pipefail

cd "$(dirname "$0")/.."

SERVIDOR="${SERVIDOR:-root@37.27.213.38}"
REMOTO="${REMOTO:-/var/www/beauty}"

ssh "$SERVIDOR" "tar -czf - -C '$REMOTO' ." | tar -xzf - -C .

echo "pull ok: $SERVIDOR:$REMOTO -> $(pwd)"
