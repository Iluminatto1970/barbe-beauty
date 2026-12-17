<?php
// Teste de integracao do webhook Hotmart contra MySQL/MariaDB.
// Precisa de um banco DESCARTAVEL: ele recria as tabelas do SaaS.
// Uso:
//   HOTMART_TEST_DSN='mysql:host=127.0.0.1;dbname=hotmart_test' \
//   HOTMART_TEST_USER=root HOTMART_TEST_PASS= \
//   php tests/hotmart-banco-test.php
// Sem HOTMART_TEST_DSN, sai com codigo 2 (nao rodou).

$dsn = getenv('HOTMART_TEST_DSN');
if (!$dsn) {
    fwrite(STDERR, "HOTMART_TEST_DSN nao definido; teste de banco nao rodou." . PHP_EOL);
    exit(2);
}

define('BB_HOTMART_SEM_BOOTSTRAP', true);
define('SA_DOMINIO_BASE', 'beautypro.site');

// Stubs das rotinas de producao (sistema/conexao.php e email.php)
$GLOBALS['provisionados'] = array();
$GLOBALS['boas_vindas'] = array();
function bb_tenant_provisionar($pdo, $tenant_id)
{
    $GLOBALS['provisionados'][] = (int) $tenant_id;
    return array('ok' => true);
}
function bb_tenant_sincronizar_admin($pdo, $tenant_id, $hash, $email)
{
    return true;
}
function bb_boas_vindas_enviar($pdo, $tenant_id)
{
    $GLOBALS['boas_vindas'][] = (int) $tenant_id;
    return array('enviado' => true);
}
function bb_hash_senha($senha)
{
    return password_hash($senha, PASSWORD_DEFAULT);
}
function bb_tenant_garantir_colunas($pdo)
{
}

require_once(__DIR__ . '/../superadmin/_hotmart.php');

$pdo = new PDO($dsn, getenv('HOTMART_TEST_USER') ?: 'root', getenv('HOTMART_TEST_PASS') ?: '', array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
));

// Schema minimo igual ao de producao (sa_garantir_tabelas + colunas Asaas)
foreach (array('hotmart_eventos', 'saas_pagamentos', 'tenant_dominios', 'tenants', 'saas_planos') as $t) {
    $pdo->exec("DROP TABLE IF EXISTS `$t`");
}
$pdo->exec("CREATE TABLE saas_planos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(60) NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0, limite_profissionais INT NOT NULL DEFAULT 0,
    limite_agendamentos INT NOT NULL DEFAULT 0, ativo VARCHAR(5) NOT NULL DEFAULT 'Sim'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO saas_planos (nome, valor, limite_agendamentos) VALUES ('Grátis', 0.00, 30), ('PRO', 49.00, 0)");
$pdo->exec("CREATE TABLE tenants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(40) NOT NULL UNIQUE,
    nome VARCHAR(100) NOT NULL, email VARCHAR(120) DEFAULT NULL, telefone VARCHAR(20) DEFAULT NULL,
    plano_id INT UNSIGNED DEFAULT NULL, status VARCHAR(12) NOT NULL DEFAULT 'trial',
    vencimento DATE DEFAULT NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    db_name VARCHAR(64) DEFAULT NULL, cpf_cnpj VARCHAR(20) DEFAULT NULL,
    senha_crip VARCHAR(255) NULL, token VARCHAR(64) NULL, origem VARCHAR(20) NULL,
    segmento VARCHAR(20) NULL, asaas_customer_id VARCHAR(40) NULL,
    asaas_subscription_id VARCHAR(40) NULL, asaas_assinatura VARCHAR(20) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE tenant_dominios (
    hostname VARCHAR(120) PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL,
    tipo VARCHAR(12) NOT NULL DEFAULT 'subdominio', verificado_em DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE saas_pagamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL,
    valor DECIMAL(10,2) NOT NULL, referencia VARCHAR(20) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pendente', pago_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    asaas_payment_id VARCHAR(40) NULL, asaas_status VARCHAR(30) NULL,
    asaas_link VARCHAR(255) NULL, asaas_venc DATE NULL,
    UNIQUE KEY idx_asaas_payment (asaas_payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$falhas = 0;
$total = 0;
function conferir($rotulo, $esperado, $obtido)
{
    global $falhas, $total;
    $total++;
    if ($esperado !== $obtido) {
        $falhas++;
        echo "FALHOU: $rotulo — esperado " . var_export($esperado, true)
            . ", obtido " . var_export($obtido, true) . PHP_EOL;
    } else {
        echo "ok: $rotulo" . PHP_EOL;
    }
}
function tenant($pdo, $email)
{
    $q = $pdo->prepare("SELECT t.*, p.valor AS plano_valor FROM tenants t
        LEFT JOIN saas_planos p ON p.id = t.plano_id WHERE t.email = :e LIMIT 1");
    $q->execute(array(':e' => $email));
    return $q->fetch(PDO::FETCH_ASSOC);
}
function evento($id, $nome, $email, $transacao, $assinante, $proxima, $produto = 9301021)
{
    $ms = function ($data) {
        return (int) (strtotime($data . 'T12:00:00-03:00') * 1000);
    };
    return array(
        'id' => $id, 'creation_date' => $ms(date('Y-m-d')), 'event' => $nome, 'version' => '2.0.0',
        'data' => array(
            'product' => array('id' => $produto, 'name' => 'Beauty PRO'),
            'buyer' => array('email' => $email, 'name' => 'Maria Silva', 'checkout_phone' => '81999990000'),
            'purchase' => array(
                'transaction' => $transacao, 'status' => 'APPROVED',
                'approved_date' => $ms(date('Y-m-d')),
                'price' => array('value' => 54.90, 'currency_value' => 'BRL'),
            ),
            'subscription' => array(
                'status' => 'ACTIVE', 'subscriber' => array('code' => $assinante),
                'date_next_charge' => $ms($proxima),
            ),
        ),
    );
}

$hoje = date('Y-m-d');
$em30 = date('Y-m-d', strtotime('+30 days'));
$em60 = date('Y-m-d', strtotime('+60 days'));

// 1) Compra aprovada de comprador novo cria estabelecimento PRO
$r = hotmart_processar($pdo, evento('evt1', 'PURCHASE_APPROVED', 'maria@exemplo.com', 'HP1', 'SUB1', $em30));
conferir('aprovada http 200', 200, $r['http']);
$t = tenant($pdo, 'maria@exemplo.com');
conferir('tenant criado ativo', 'ativo', $t['status']);
conferir('tenant no plano pago', '49.00', $t['plano_valor']);
conferir('vencimento = proxima cobranca', $em30, $t['vencimento']);
conferir('origem hotmart', 'hotmart', $t['origem']);
conferir('assinante gravado', 'SUB1', $t['hotmart_subscriber_code']);
conferir('subdominio registrado', 1, (int) $pdo->query("SELECT COUNT(*) FROM tenant_dominios WHERE tenant_id = " . (int) $t['id'])->fetchColumn());
conferir('pagamento registrado pago', 'pago', $pdo->query("SELECT status FROM saas_pagamentos WHERE asaas_payment_id = 'hotmart:HP1'")->fetchColumn());

// 2) Reenvio do mesmo evento nao duplica
$r = hotmart_processar($pdo, evento('evt1', 'PURCHASE_APPROVED', 'maria@exemplo.com', 'HP1', 'SUB1', $em30));
conferir('reenvio marcado duplicado', true, $r['duplicado']);
conferir('continua 1 tenant', 1, (int) $pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn());
conferir('continua 1 pagamento', 1, (int) $pdo->query("SELECT COUNT(*) FROM saas_pagamentos")->fetchColumn());

// 3) Renovacao (nova transacao, mesmo assinante) estende sem duplicar
$r = hotmart_processar($pdo, evento('evt2', 'PURCHASE_APPROVED', 'maria@exemplo.com', 'HP2', 'SUB1', $em60));
$t = tenant($pdo, 'maria@exemplo.com');
conferir('renovacao estende vencimento', $em60, $t['vencimento']);
conferir('renovacao nao duplica tenant', 1, (int) $pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn());

// 4) Atraso dentro da graca mantem PRO; reconciliador apos graca rebaixa
hotmart_processar($pdo, evento('evt3', 'PURCHASE_DELAYED', 'maria@exemplo.com', 'HP3', 'SUB1', $em60));
$t = tenant($pdo, 'maria@exemplo.com');
conferir('atraso marca atrasada', 'atrasada', $t['hotmart_assinatura']);
conferir('atraso na graca mantem ativo', 'ativo', $t['status']);
$depois_da_graca = date('Y-m-d', strtotime($em60 . ' +6 days'));
$rec = hotmart_reconciliar($pdo, $depois_da_graca);
conferir('reconciliador rebaixa atraso', 1, $rec['atraso_rebaixados']);
$t = tenant($pdo, 'maria@exemplo.com');
conferir('apos graca cai para trial', 'trial', $t['status']);
conferir('apos graca plano gratis', '0.00', $t['plano_valor']);
conferir('estado suspensa', 'suspensa', $t['hotmart_assinatura']);

// 5) Nova aprovada religa; cancelamento mantem ciclo; fim do ciclo rebaixa
hotmart_processar($pdo, evento('evt4', 'PURCHASE_APPROVED', 'maria@exemplo.com', 'HP4', 'SUB1', $em60));
$t = tenant($pdo, 'maria@exemplo.com');
conferir('reaprovada volta ativo PRO', 'ativo', $t['status']);
hotmart_processar($pdo, evento('evt5', 'SUBSCRIPTION_CANCELLATION', 'maria@exemplo.com', 'HP4', 'SUB1', $em60));
$t = tenant($pdo, 'maria@exemplo.com');
conferir('cancelamento marca cancelada', 'cancelada', $t['hotmart_assinatura']);
conferir('cancelamento mantem ciclo ativo', 'ativo', $t['status']);
$rec = hotmart_reconciliar($pdo, date('Y-m-d', strtotime($em60 . ' +1 day')));
conferir('reconciliador encerra ciclo vencido', 1, $rec['cancelamento_rebaixados']);
$t = tenant($pdo, 'maria@exemplo.com');
conferir('ciclo vencido cai para trial', 'trial', $t['status']);

// 6) Reembolso revoga na hora
hotmart_processar($pdo, evento('evt6', 'PURCHASE_APPROVED', 'maria@exemplo.com', 'HP6', 'SUB1', $em60));
hotmart_processar($pdo, evento('evt7', 'PURCHASE_REFUNDED', 'maria@exemplo.com', 'HP6', 'SUB1', $em60));
$t = tenant($pdo, 'maria@exemplo.com');
conferir('reembolso revoga estado', 'revogada', $t['hotmart_assinatura']);
conferir('reembolso cai para trial', 'trial', $t['status']);
conferir('pagamento estornado', 'estornado', $pdo->query("SELECT status FROM saas_pagamentos WHERE asaas_payment_id = 'hotmart:HP6'")->fetchColumn());

// 7) Outro produto da mesma conta e ignorado
$r = hotmart_processar($pdo, evento('evt8', 'PURCHASE_APPROVED', 'outro@exemplo.com', 'HP8', 'SUB8', $em30, 1111111));
conferir('outro produto http 200', 200, $r['http']);
conferir('outro produto nao cria tenant', false, tenant($pdo, 'outro@exemplo.com'));

// 8) Quem paga pelo Asaas nao perde PRO em chargeback Hotmart
$pdo->exec("INSERT INTO tenants (slug, nome, email, plano_id, status, vencimento, origem, asaas_subscription_id, asaas_assinatura)
    VALUES ('asaas-cliente', 'Cliente Asaas', 'asaas@exemplo.com', 2, 'ativo', '$em30', 'autocadastro', 'sub_asaas', 'ativa')");
hotmart_processar($pdo, evento('evt9', 'PURCHASE_APPROVED', 'asaas@exemplo.com', 'HP9', 'SUB9', $em30));
conferir('aprovada nao duplica tenant Asaas', 2, (int) $pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn());
hotmart_processar($pdo, evento('evt10', 'PURCHASE_CHARGEBACK', 'asaas@exemplo.com', 'HP9', 'SUB9', $em30));
$t = tenant($pdo, 'asaas@exemplo.com');
conferir('chargeback nao derruba quem paga Asaas', 'ativo', $t['status']);
conferir('chargeback registra revogada', 'revogada', $t['hotmart_assinatura']);

// 9) Evento sem cadastro correspondente nao cria nada
$r = hotmart_processar($pdo, evento('evt11', 'PURCHASE_DELAYED', 'ninguem@exemplo.com', 'HP11', 'SUB11', $em30));
conferir('atraso sem cadastro http 200', 200, $r['http']);
conferir('atraso sem cadastro nao cria tenant', false, tenant($pdo, 'ninguem@exemplo.com'));

echo PHP_EOL . ($total - $falhas) . "/$total casos ok" . PHP_EOL;
exit($falhas > 0 ? 1 : 0);
