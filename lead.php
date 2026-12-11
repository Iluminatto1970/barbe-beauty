<?php
// ============================================================
// API PUBLICA DE LEADS
// ------------------------------------------------------------
// Recebe o formulario da landing. Responde JSON para o fetch e
// redireciona de volta a pagina quando o formulario e enviado
// sem JavaScript.
// ============================================================
require_once(__DIR__ . '/sistema/conexao.php');
require_once(__DIR__ . '/sistema/leads.php');

function bb_lead_api_json()
{
    $aceita = isset($_SERVER['HTTP_ACCEPT']) ? strtolower((string) $_SERVER['HTTP_ACCEPT']) : '';
    $ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    return $ajax || strpos($aceita, 'application/json') !== false;
}

function bb_lead_api_destino()
{
    $referer = isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '';
    $host = isset($_SERVER['HTTP_HOST']) ? bb_normalizar_host($_SERVER['HTTP_HOST']) : '';
    if ($referer !== '') {
        $partes = parse_url($referer);
        if ($partes && isset($partes['host']) && bb_normalizar_host($partes['host']) === $host) {
            $caminho = isset($partes['path']) ? $partes['path'] : '/';
            $query = isset($partes['query']) ? '?' . $partes['query'] : '';
            return $caminho . $query;
        }
    }
    $base = isset($GLOBALS['url_sistema']) ? rtrim((string) $GLOBALS['url_sistema'], '/') : '';
    return $base . '/landing.php';
}

function bb_lead_api_responder($status, $dados, $json)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Cache-Control: no-store, max-age=0');
    }
    if ($json) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $destino = bb_lead_api_destino();
    $separador = strpos($destino, '?') === false ? '?' : '&';
    if (empty($dados['ok'])) {
        $destino .= $separador . 'lead_erro=1';
    } else {
        $destino .= $separador . 'lead=ok';
    }
    if (!headers_sent()) {
        header('Location: ' . $destino, true, 303);
    }
    exit;
}

$json = bb_lead_api_json();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (!headers_sent()) {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(array('ok' => false, 'erro' => 'Método não permitido.'), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!bb_demo_disponivel()) {
    bb_lead_api_responder(404, array('ok' => false, 'erro' => 'Não encontrado.'), $json);
}

// Origem cruzada e rejeitada quando o navegador informa Origin.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $origemHost = parse_url((string) $_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    if ($origemHost && bb_normalizar_host($origemHost) !== bb_normalizar_host(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')) {
        bb_lead_api_responder(403, array('ok' => false, 'erro' => 'Origem não autorizada.'), $json);
    }
}

$espera = bb_rate_limit_publico_espera('lead', 10, 900);
if ($espera > 0) {
    if (!headers_sent()) {
        header('Retry-After: ' . (int) $espera);
    }
    bb_lead_api_responder(429, array('ok' => false, 'erro' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'), $json);
}

$entrada = $_POST;
$contentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower((string) $_SERVER['CONTENT_TYPE']) : '';
if (strpos($contentType, 'application/json') !== false) {
    $lido = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($lido)) {
        $entrada = $lido;
    }
}

// Campo oculto: preenchido por robôs. Responde sucesso sem gravar nada.
if (!empty($entrada['website'])) {
    bb_lead_api_responder(200, array('ok' => true, 'lead' => array('nome' => '')), $json);
}

$pagina = isset($entrada['pagina']) ? $entrada['pagina'] : '';
if (trim((string) $pagina) === '' && !empty($_SERVER['HTTP_REFERER'])) {
    $pagina = $_SERVER['HTTP_REFERER'];
}

if (!($pdo_controle instanceof PDO)) {
    bb_lead_api_responder(503, array('ok' => false, 'erro' => 'Captura de contato temporariamente indisponível.'), $json);
}

try {
    $resultado = bb_lead_criar($pdo_controle, $entrada, array('pagina' => $pagina));
} catch (Exception $e) {
    error_log('lead: ' . $e->getMessage());
    bb_lead_api_responder(500, array('ok' => false, 'erro' => 'Não foi possível salvar seu contato agora. Tente novamente.'), $json);
}

if (!$resultado['ok']) {
    bb_rate_limit_publico_conta('lead', 900);
    $mensagens = array_values($resultado['erros']);
    bb_lead_api_responder(422, array(
        'ok'     => false,
        'erro'   => count($mensagens) > 0 ? $mensagens[0] : 'Confira os dados informados.',
        'campos' => $resultado['erros'],
    ), $json);
}

bb_rate_limit_publico_conta('lead', 900);
$seguro = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (!headers_sent()) {
    setcookie('bb_lead_ok', '1', time() + 31536000, '/', '', $seguro, true);
}
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['bb_lead_ok'] = 1;
}

bb_lead_api_responder(200, array(
    'ok'       => true,
    'mensagem' => 'Contato recebido. Nossa equipe vai falar com você.',
    'lead'     => array(
        'id'    => (int) $resultado['id'],
        'nome'  => $resultado['lead']['nome'],
    ),
), $json);
