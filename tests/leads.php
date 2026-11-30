<?php
// ============================================================
// TESTE REPRODUZIVEL DO FLUXO DE LEADS
// ------------------------------------------------------------
// Cobre validacao, persistencia, busca/paginacao, API publica e
// autorizacao do painel. Usa um banco descartavel e um servidor
// PHP local temporario para exercitar as rotas reais.
//
// Uso, na raiz do projeto (com MariaDB/MySQL acessivel):
//   DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=root DB_PASSWORD= \
//     php tests/leads.php
// ============================================================
require_once __DIR__ . '/../sistema/leads.php';

$host = getenv('DB_HOST');
$host = ($host === false || trim($host) === '') ? '127.0.0.1' : trim($host);
$porta = getenv('DB_PORT');
$porta = ($porta === false || trim($porta) === '') ? '3306' : trim($porta);
$usuario = getenv('DB_USER');
$usuario = ($usuario === false || trim($usuario) === '') ? 'root' : trim($usuario);
$senha = getenv('DB_PASSWORD');
$senha = ($senha === false) ? '' : $senha;

$testeBanco = 'barbearia_leads_test_' . getmypid() . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
$falhas = array();
$pdo = null;
$pdoAdmin = null;
$processo = null;
$logServidor = sys_get_temp_dir() . '/barbearia-leads-test-' . getmypid() . '.log';

function bb_teste_lead_checar($rotulo, $esperado, $atual, &$falhas)
{
    if ($esperado === $atual) {
        echo "[PASS] {$rotulo}\n";
        return;
    }
    $falhas[] = $rotulo;
    echo "[FAIL] {$rotulo}\n";
    echo '  esperado: ' . json_encode($esperado, JSON_UNESCAPED_UNICODE) . "\n";
    echo '  atual:    ' . json_encode($atual, JSON_UNESCAPED_UNICODE) . "\n";
}

function bb_teste_lead_http($url, $metodo = 'GET', $corpo = null, $cabecalhos = array())
{
    $cabecalhos[] = 'Connection: close';
    if ($corpo !== null) {
        $cabecalhos[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $contexto = stream_context_create(array(
        'http' => array(
            'method'           => $metodo,
            'header'           => implode("\r\n", $cabecalhos),
            'content'          => $corpo === null ? '' : $corpo,
            'ignore_errors'    => true,
            'follow_location'  => 0,
            'timeout'          => 8,
        ),
    ));
    $resposta = @file_get_contents($url, false, $contexto);
    $status = 0;
    $headers = isset($http_response_header) ? $http_response_header : array();
    if (isset($headers[0]) && preg_match('~HTTP/\S+\s+(\d{3})~', $headers[0], $m)) {
        $status = (int) $m[1];
    }
    return array(
        'status'  => $status,
        'headers' => $headers,
        'body'    => $resposta === false ? '' : $resposta,
    );
}

function bb_teste_lead_cookie($headers)
{
    $cookie = '';
    foreach ($headers as $linha) {
        if (stripos($linha, 'Set-Cookie:') === 0) {
            $par = trim(substr($linha, 11));
            $par = explode(';', $par);
            $cookie = trim($par[0]);
        }
    }
    return $cookie;
}

try {
    $pdoAdmin = new PDO("mysql:host=$host;port=$porta;charset=utf8mb4", $usuario, $senha, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ));
    $pdoAdmin->exec("CREATE DATABASE `$testeBanco` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

    $pdo = new PDO("mysql:dbname=$testeBanco;host=$host;port=$porta;charset=utf8mb4", $usuario, $senha, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ));
    bb_leads_garantir_tabela($pdo);

    // 1. Validacao e normalizacao.
    $base = array(
        'nome' => '  Maria   Teste ',
        'email' => 'MARIA@EXAMPLE.COM',
        'telefone' => '+55 (11) 98888-7777',
        'consentimento' => '1',
        'origem' => 'landing',
    );
    $validado = bb_lead_validar($base);
    bb_teste_lead_checar('lead valido', true, $validado['ok'], $falhas);
    bb_teste_lead_checar('nome normalizado', 'Maria Teste', $validado['dados']['nome'], $falhas);
    bb_teste_lead_checar('email normalizado', 'maria@example.com', $validado['dados']['email'], $falhas);
    bb_teste_lead_checar('telefone formatado', '(11) 98888-7777', $validado['dados']['telefone'], $falhas);

    $semContato = $base;
    $semContato['email'] = '';
    $semContato['telefone'] = '';
    $r = bb_lead_validar($semContato);
    bb_teste_lead_checar('exige ao menos um contato', true, isset($r['erros']['contato']), $falhas);

    $emailRuim = $base;
    $emailRuim['email'] = 'sem-arroba';
    $r = bb_lead_validar($emailRuim);
    bb_teste_lead_checar('rejeita email invalido', true, isset($r['erros']['email']), $falhas);

    $telefoneRuim = $base;
    $telefoneRuim['telefone'] = '(11) 1234';
    $r = bb_lead_validar($telefoneRuim);
    bb_teste_lead_checar('rejeita telefone invalido', true, isset($r['erros']['telefone']), $falhas);

    $semConsentimento = $base;
    $semConsentimento['consentimento'] = '';
    $r = bb_lead_validar($semConsentimento);
    bb_teste_lead_checar('exige consentimento LGPD', true, isset($r['erros']['consentimento']), $falhas);

    // 2. Persistencia com data/hora do consentimento e pagina de origem.
    $criado = bb_lead_criar($pdo, $base, array('pagina' => 'https://beauty.example/landing.php?segmento=salao'));
    bb_teste_lead_checar('lead persistido', true, $criado['ok'], $falhas);
    bb_teste_lead_checar('id gerado', true, $criado['id'] > 0, $falhas);
    $linha = $pdo->query('SELECT * FROM saas_leads WHERE id = ' . (int) $criado['id'])->fetch(PDO::FETCH_ASSOC);
    bb_teste_lead_checar('consentimento gravado', 1, (int) $linha['consentimento'], $falhas);
    bb_teste_lead_checar('data do consentimento gravada', true, !empty($linha['consentimento_em']), $falhas);
    bb_teste_lead_checar('pagina interna gravada', '/landing.php', $linha['pagina'], $falhas);

    // 3. Busca por nome, e-mail, telefone formatado e digitos.
    $ana = bb_lead_criar($pdo, array('nome' => 'Ana Souza', 'email' => 'ana@example.com', 'telefone' => '(21) 97777-6666', 'consentimento' => '1', 'origem' => 'landing'));
    $carlos = bb_lead_criar($pdo, array('nome' => 'Carlos Lima', 'email' => 'carlos@example.com', 'telefone' => '(31) 96666-5555', 'consentimento' => '1', 'origem' => 'sistema'));
    bb_teste_lead_checar('tres leads criados', true, $ana['ok'] && $carlos['ok'], $falhas);

    $porNome = bb_leads_buscar($pdo, 'Maria', 1, 20);
    bb_teste_lead_checar('busca por nome', 1, $porNome['total'], $falhas);
    $porEmail = bb_leads_buscar($pdo, 'ana@example.com', 1, 20);
    bb_teste_lead_checar('busca por email', 1, $porEmail['total'], $falhas);
    $porTelefone = bb_leads_buscar($pdo, '(21) 97777-6666', 1, 20);
    bb_teste_lead_checar('busca por telefone formatado', 1, $porTelefone['total'], $falhas);
    $porDigitos = bb_leads_buscar($pdo, '31966665555', 1, 20);
    bb_teste_lead_checar('busca por telefone sem mascara', 1, $porDigitos['total'], $falhas);
    $semResultado = bb_leads_buscar($pdo, 'inexistente', 1, 20);
    bb_teste_lead_checar('busca sem resultado', 0, $semResultado['total'], $falhas);

    $paginado = bb_leads_buscar($pdo, '', 2, 2);
    bb_teste_lead_checar('paginacao: total', 3, $paginado['total'], $falhas);
    bb_teste_lead_checar('paginacao: paginas', 2, $paginado['paginas'], $falhas);
    bb_teste_lead_checar('paginacao: itens da pagina 2', 1, count($paginado['itens']), $falhas);

    // 4. Autorizacao do painel e API real por HTTP.
    $pdo->exec("CREATE TABLE super_admins (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(80) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        senha_crip VARCHAR(255) NOT NULL,
        ativo VARCHAR(5) NOT NULL DEFAULT 'Sim',
        criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $hash = password_hash('senha-teste-leads', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO super_admins (nome, email, senha_crip, ativo) VALUES (?, ?, ?, ?)')
        ->execute(array('Teste Leads', 'admin@leads.example', $hash, 'Sim'));

    putenv('DB_HOST=' . $host);
    putenv('DB_PORT=' . $porta);
    putenv('DB_NAME=' . $testeBanco);
    putenv('DB_USER=' . $usuario);
    putenv('DB_PASSWORD=' . $senha);
    putenv('APP_BASE_PATH=');
    putenv('BB_DOMINIO_BASE=iluminatto.online');
    putenv('SA_DOMINIO_BASE=iluminatto.online');
    putenv('SHOW_DB_ERROR=0');

    $portaHttp = random_int(18000, 19000);
    $raiz = dirname(__DIR__);
    $cmd = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $portaHttp . ' -t ' . escapeshellarg($raiz);
    $descritores = array(
        0 => array('pipe', 'r'),
        1 => array('file', $logServidor, 'a'),
        2 => array('file', $logServidor, 'a'),
    );
    $processo = proc_open($cmd, $descritores, $pipes, $raiz);
    if (!is_resource($processo)) {
        throw new RuntimeException('nao foi possivel iniciar o servidor PHP de teste');
    }
    fclose($pipes[0]);

    // localhost (nao 127.0.0.1): no banco local de desenvolvimento o IP
    // pode estar cadastrado como dominio de um tenant, e o teste precisa
    // exercitar a instalacao principal/controle.
    $baseUrl = 'http://localhost:' . $portaHttp;
    $pronto = false;
    for ($i = 0; $i < 60; $i++) {
        $teste = bb_teste_lead_http($baseUrl . '/lead.php');
        if ($teste['status'] > 0) {
            $pronto = true;
            break;
        }
        usleep(100000);
    }
    if (!$pronto) {
        throw new RuntimeException('servidor PHP de teste nao respondeu: ' . @file_get_contents($logServidor));
    }

    $semLogin = bb_teste_lead_http($baseUrl . '/superadmin/leads.php');
    bb_teste_lead_checar('painel exige login', 302, $semLogin['status'], $falhas);
    $redirecionouLogin = false;
    foreach ($semLogin['headers'] as $linha) {
        if (stripos($linha, 'Location:') === 0 && stripos($linha, 'login.php') !== false) {
            $redirecionouLogin = true;
        }
    }
    bb_teste_lead_checar('login redireciona para autenticacao', true, $redirecionouLogin, $falhas);

    $login = bb_teste_lead_http(
        $baseUrl . '/superadmin/autenticar.php',
        'POST',
        http_build_query(array('email' => 'admin@leads.example', 'senha' => 'senha-teste-leads'))
    );
    bb_teste_lead_checar('login do superadmin', 302, $login['status'], $falhas);
    $cookie = bb_teste_lead_cookie($login['headers']);
    bb_teste_lead_checar('sessao criada no login', true, $cookie !== '', $falhas);

    $painel = bb_teste_lead_http($baseUrl . '/superadmin/leads.php?q=Maria', 'GET', null, array('Cookie: ' . $cookie));
    bb_teste_lead_checar('painel autenticado responde', 200, $painel['status'], $falhas);
    bb_teste_lead_checar('painel mostra lead buscado', true, strpos($painel['body'], 'Maria Teste') !== false, $falhas);

    $postApi = http_build_query(array(
        'nome' => 'Lead API',
        'email' => 'api@example.com',
        'telefone' => '(41) 95555-4444',
        'consentimento' => '1',
        'origem' => 'landing',
        'pagina' => '/landing.php',
    ));
    $api = bb_teste_lead_http($baseUrl . '/lead.php', 'POST', $postApi, array('Accept: application/json'));
    $apiDados = json_decode($api['body'], true);
    bb_teste_lead_checar('api publica aceita lead', 200, $api['status'], $falhas);
    bb_teste_lead_checar('api confirma gravacao', true, !empty($apiDados['ok']), $falhas);
    $novo = $pdo->query("SELECT nome, email, consentimento FROM saas_leads WHERE email = 'api@example.com' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    bb_teste_lead_checar('api persistiu no banco de controle', 'Lead API', $novo ? $novo['nome'] : '', $falhas);
    bb_teste_lead_checar('api gravou consentimento', 1, $novo ? (int) $novo['consentimento'] : 0, $falhas);

    $invalido = bb_teste_lead_http($baseUrl . '/lead.php', 'POST', http_build_query(array(
        'nome' => 'Sem Contato',
        'email' => 'invalido',
        'telefone' => '',
        'consentimento' => '1',
        'origem' => 'landing',
    )), array('Accept: application/json'));
    bb_teste_lead_checar('api rejeita dados invalidos', 422, $invalido['status'], $falhas);
} catch (Exception $e) {
    $falhas[] = 'excecao';
    fwrite(STDERR, '[ERRO] ' . $e->getMessage() . "\n");
} finally {
    if (is_resource($processo)) {
        $estadoProcesso = proc_get_status($processo);
        if (DIRECTORY_SEPARATOR === '\\' && !empty($estadoProcesso['pid'])) {
            // No Windows proc_terminate pode deixar o processo preso e o
            // proc_close esperar para sempre. taskkill /T encerra a arvore.
            @exec('taskkill /F /T /PID ' . (int) $estadoProcesso['pid'] . ' 2>NUL');
        } else {
            proc_terminate($processo);
        }
        proc_close($processo);
    }
    $pdo = null;
    if ($pdoAdmin instanceof PDO) {
        try {
            $pdoAdmin->exec("DROP DATABASE IF EXISTS `$testeBanco`");
            $pdoAdmin->exec("DROP DATABASE IF EXISTS `{$testeBanco}_demo`");
        } catch (Exception $e) {
            $falhas[] = 'limpeza do banco';
            fwrite(STDERR, '[ERRO] limpeza: ' . $e->getMessage() . "\n");
        }
    }
    @unlink($logServidor);
}

if (count($falhas) === 0) {
    echo "OK: fluxo de leads validado; banco temporario removido.\n";
    exit(0);
}

echo 'FALHOU: ' . implode(', ', $falhas) . "\n";
exit(1);
