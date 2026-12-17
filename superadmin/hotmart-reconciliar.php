<?php
// ============================================================
// RECONCILIADOR HOTMART (cron diario, somente CLI)
// ------------------------------------------------------------
// Aplica as transicoes por tempo que o webhook nao avisa na
// hora certa: atraso alem da graca (HOTMART_GRACA_DIAS) e
// cancelamento com ciclo vencido caem para o plano gratis.
// Agendar 1x/dia no servidor, por exemplo:
//   15 3 * * * php /caminho/do/site/superadmin/hotmart-reconciliar.php
// Saida: uma linha JSON com as contagens.
// ============================================================

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once(__DIR__ . '/_auth.php');
require_once(__DIR__ . '/_asaas.php');
require_once(__DIR__ . '/_hotmart.php');

try {
    sa_garantir_tabelas($pdo);
    asaas_garantir_colunas($pdo);
    $resultado = hotmart_reconciliar($pdo);
    echo json_encode($resultado) . PHP_EOL;
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'hotmart-reconciliar: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
