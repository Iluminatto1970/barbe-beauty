<?php
// ============================================================
// WEBHOOK DA HOTMART (webhook 2.0.0)
// ------------------------------------------------------------
// Configure no painel da Hotmart (produto Beauty PRO 9301021):
//   URL: https://beautypro.site/superadmin/webhook-hotmart.php
//   Versao: 2.0.0
//   Eventos: compra aprovada, compra completa, compra atrasada,
//   compra cancelada, reembolso, chargeback, cancelamento de
//   assinatura e atualizacao da data de cobranca.
// O token do header X-HOTMART-HOTTOK precisa ser o mesmo valor
// da variavel de ambiente HOTMART_HOTTOK no servidor.
// A logica (criar/liberar/rebaixar estabelecimento) fica em
// _hotmart.php; aqui so autenticacao e envelope HTTP.
// ============================================================

require_once(__DIR__ . '/_auth.php');
require_once(__DIR__ . '/_asaas.php');
require_once(__DIR__ . '/_hotmart.php');

header('Content-Type: application/json; charset=utf-8');

function wh_hotmart_responder($codigo, $mensagem)
{
    http_response_code($codigo);
    echo json_encode(array('mensagem' => $mensagem));
    exit;
}

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    wh_hotmart_responder(405, 'Metodo nao permitido.');
}

$cfg = hotmart_config();
if ($cfg['hottok'] === '') {
    // Sem token configurado o endpoint fica fechado, nunca aberto.
    error_log('hotmart-webhook: HOTMART_HOTTOK nao configurado no servidor.');
    wh_hotmart_responder(503, 'Webhook sem token configurado.');
}

$token_recebido = isset($_SERVER['HTTP_X_HOTMART_HOTTOK']) ? (string) $_SERVER['HTTP_X_HOTMART_HOTTOK'] : '';
if (!hotmart_hottok_valido($cfg['hottok'], $token_recebido)) {
    wh_hotmart_responder(401, 'Token invalido.');
}

$corpo = file_get_contents('php://input');
$payload = json_decode((string) $corpo, true);
if (!is_array($payload) || empty($payload['event'])) {
    wh_hotmart_responder(400, 'Evento invalido.');
}

try {
    sa_garantir_tabelas($pdo);
    asaas_garantir_colunas($pdo);
    $resultado = hotmart_processar($pdo, $payload);
} catch (Exception $e) {
    error_log('hotmart-webhook: falha inesperada: ' . $e->getMessage());
    wh_hotmart_responder(500, 'Falha ao processar o evento.');
}

wh_hotmart_responder($resultado['http'], $resultado['mensagem']);
