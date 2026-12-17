<?php
// ============================================================
// INTEGRACAO HOTMART (assinatura PRO vendida na Hotmart)
// ------------------------------------------------------------
// Produto Hotmart 9301021, R$ 54,90/mes, afiliado 30% + 10%
// recorrente (comissao e da Hotmart; aqui so o provisionamento).
//
// O acesso segue o mesmo modelo do Asaas (superadmin/_asaas.php):
// tenants.status ('ativo' libera, 'trial' = plano gratis),
// tenants.plano_id -> saas_planos, tenants.vencimento (DATE).
// A diferenca: quem compra na Hotmart ainda nao tem cadastro,
// entao o PURCHASE_APPROVED cria o estabelecimento (tenant) pelo
// e-mail do comprador, sem duplicar quem ja existe.
//
// Segredos NUNCA no codigo. Variaveis de ambiente:
//   HOTMART_HOTTOK       token do header X-HOTMART-HOTTOK (obrigatorio)
//   HOTMART_PRODUTO_ID   padrao 9301021
//   HOTMART_GRACA_DIAS   dias de graca apos atraso, padrao 5
//   HOTMART_VALOR        preco esperado, padrao 54.90 (so alerta)
// Tambem sao lidas do arquivo de segredos do Asaas
// (ASAAS_ENV_FILE / .secrets/asaas.env), via asaas_env().
// ============================================================

if (!defined('BB_HOTMART_SEM_BOOTSTRAP') && !function_exists('asaas_env')) {
    $bb_hotmart_asaas = __DIR__ . '/_asaas.php';
    if (is_readable($bb_hotmart_asaas)) {
        require_once($bb_hotmart_asaas);
    }
    unset($bb_hotmart_asaas);
}

if (!function_exists('hotmart_env')) {
    function hotmart_env($nome, $padrao = '')
    {
        $valor = getenv($nome);
        if ($valor !== false && $valor !== '') {
            return $valor;
        }
        if (function_exists('asaas_env')) {
            return asaas_env($nome, $padrao);
        }
        return $padrao;
    }
}

if (!function_exists('hotmart_config')) {
    function hotmart_config()
    {
        $graca = (int) hotmart_env('HOTMART_GRACA_DIAS', '5');
        if ($graca < 0) {
            $graca = 0;
        }
        if ($graca > 30) {
            $graca = 30;
        }
        return array(
            'hottok'     => trim((string) hotmart_env('HOTMART_HOTTOK', '')),
            'produto_id' => (int) hotmart_env('HOTMART_PRODUTO_ID', '9301021'),
            'graca_dias' => $graca,
            'valor'      => (float) str_replace(',', '.', (string) hotmart_env('HOTMART_VALOR', '54.90')),
        );
    }
}

if (!function_exists('hotmart_hottok_valido')) {
    // Comparacao em tempo constante; sem token configurado, nada passa.
    function hotmart_hottok_valido($esperado, $recebido)
    {
        $esperado = (string) $esperado;
        $recebido = (string) $recebido;
        if ($esperado === '' || $recebido === '') {
            return false;
        }
        return hash_equals($esperado, $recebido);
    }
}

if (!function_exists('hotmart_data')) {
    // Hotmart manda datas em milissegundos desde epoch (creation_date,
    // approved_date, date_next_charge). Aceita tambem segundos e
    // string Y-m-d. Devolve 'Y-m-d' no fuso de Recife ou ''.
    function hotmart_data($valor)
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        if (is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}/', $valor)) {
            return substr($valor, 0, 10);
        }
        if (!is_numeric($valor)) {
            return '';
        }
        $numero = (float) $valor;
        if ($numero <= 0) {
            return '';
        }
        // > 1e11 so pode ser milissegundos (segundos atuais ~1,7e9)
        $segundos = ($numero > 100000000000) ? (int) ($numero / 1000) : (int) $numero;
        try {
            $dt = new DateTime('@' . $segundos);
            $dt->setTimezone(new DateTimeZone('America/Recife'));
            return $dt->format('Y-m-d');
        } catch (Exception $e) {
            return '';
        }
    }
}

if (!function_exists('hotmart_extrair')) {
    // Normaliza o payload 2.0.0 num array plano. Campos ausentes
    // viram ''/0: evento de assinatura e de compra tem formatos
    // diferentes e nenhum campo alem de event e garantido.
    function hotmart_extrair($payload)
    {
        $data = (isset($payload['data']) && is_array($payload['data'])) ? $payload['data'] : array();
        $produto = (isset($data['product']) && is_array($data['product'])) ? $data['product'] : array();
        $comprador = (isset($data['buyer']) && is_array($data['buyer'])) ? $data['buyer'] : array();
        $compra = (isset($data['purchase']) && is_array($data['purchase'])) ? $data['purchase'] : array();
        $assinatura = (isset($data['subscription']) && is_array($data['subscription'])) ? $data['subscription'] : array();
        $assinante = (isset($assinatura['subscriber']) && is_array($assinatura['subscriber'])) ? $assinatura['subscriber'] : array();
        $preco = (isset($compra['price']) && is_array($compra['price'])) ? $compra['price'] : array();

        $proxima = '';
        if (isset($assinatura['date_next_charge'])) {
            $proxima = hotmart_data($assinatura['date_next_charge']);
        }
        if ($proxima === '' && isset($compra['date_next_charge'])) {
            $proxima = hotmart_data($compra['date_next_charge']);
        }

        return array(
            'evento'            => isset($payload['event']) ? strtoupper(trim((string) $payload['event'])) : '',
            'evento_id'         => isset($payload['id']) ? trim((string) $payload['id']) : '',
            'versao'            => isset($payload['version']) ? (string) $payload['version'] : '',
            'criado_em'         => isset($payload['creation_date']) ? hotmart_data($payload['creation_date']) : '',
            'produto_id'        => isset($produto['id']) ? (int) $produto['id'] : 0,
            'email'             => isset($comprador['email']) ? strtolower(trim((string) $comprador['email'])) : '',
            'nome'              => isset($comprador['name']) ? trim((string) $comprador['name']) : '',
            'telefone'          => isset($comprador['checkout_phone']) ? preg_replace('/\D+/', '', (string) $comprador['checkout_phone']) : '',
            'documento'         => isset($comprador['document']) ? preg_replace('/\D+/', '', (string) $comprador['document']) : '',
            'transacao'         => isset($compra['transaction']) ? trim((string) $compra['transaction']) : '',
            'compra_status'     => isset($compra['status']) ? strtoupper(trim((string) $compra['status'])) : '',
            'aprovado_em'       => isset($compra['approved_date']) ? hotmart_data($compra['approved_date']) : '',
            'proxima_cobranca'  => $proxima,
            'recorrencia'       => isset($compra['recurrence_number']) ? (int) $compra['recurrence_number'] : 0,
            'valor'             => isset($preco['value']) ? (float) $preco['value'] : 0.0,
            'moeda'             => isset($preco['currency_value']) ? strtoupper(trim((string) $preco['currency_value'])) : '',
            'assinante_codigo'  => isset($assinante['code']) ? trim((string) $assinante['code']) : '',
            'assinatura_status' => isset($assinatura['status']) ? strtoupper(trim((string) $assinatura['status'])) : '',
        );
    }
}

if (!function_exists('hotmart_acao')) {
    // Mapa evento -> acao no acesso. Desconhecido/informativo: ignorar
    // (responde 200, nao mexe em nada), igual ao webhook do Asaas.
    function hotmart_acao($evento)
    {
        switch (strtoupper(trim((string) $evento))) {
            case 'PURCHASE_APPROVED':
            case 'PURCHASE_COMPLETE':
                return 'ativar';
            case 'PURCHASE_DELAYED':
                return 'atraso';
            case 'SUBSCRIPTION_CANCELLATION':
            case 'PURCHASE_CANCELED':
                return 'cancelamento';
            case 'PURCHASE_REFUNDED':
            case 'PURCHASE_CHARGEBACK':
                return 'revogar';
            case 'UPDATE_SUBSCRIPTION_CHARGE_DATE':
                return 'atualizar_vencimento';
            default:
                return 'ignorar';
        }
    }
}

if (!function_exists('hotmart_acesso_ate')) {
    // Ate quando o ciclo pago vale: proxima cobranca da Hotmart se
    // vier; senao aprovacao + 1 mes; senao hoje + 1 mes. Teto de
    // 400 dias a partir da base para data absurda nao virar acesso
    // eterno (plano anual legitimo cabe no teto).
    function hotmart_acesso_ate($ext, $hoje = '')
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $hoje)) {
            $hoje = date('Y-m-d');
        }
        $base = !empty($ext['aprovado_em']) ? $ext['aprovado_em'] : $hoje;
        $ate = '';
        if (!empty($ext['proxima_cobranca']) && $ext['proxima_cobranca'] > $base) {
            $ate = $ext['proxima_cobranca'];
        } else {
            $ate = date('Y-m-d', strtotime($base . ' +1 month'));
        }
        $teto = date('Y-m-d', strtotime($base . ' +400 days'));
        if ($ate > $teto) {
            $ate = $teto;
        }
        return $ate;
    }
}

if (!function_exists('hotmart_decisao_atraso')) {
    // Dentro da graca o PRO continua; passou vencimento+graca, cai
    // para o plano gratis (dados preservados, sem bloquear tudo).
    function hotmart_decisao_atraso($vencimento, $graca_dias, $hoje = '')
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $hoje)) {
            $hoje = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $vencimento)) {
            // Sem vencimento conhecido nao ha graca para contar.
            return 'rebaixar';
        }
        $limite = date('Y-m-d', strtotime($vencimento . ' +' . max(0, (int) $graca_dias) . ' days'));
        return ($hoje <= $limite) ? 'graca' : 'rebaixar';
    }
}

if (!function_exists('hotmart_slug_base')) {
    // Endereco inicial do estabelecimento a partir do nome do
    // comprador (ou do e-mail). Colisao e resolvida na criacao.
    function hotmart_slug_base($nome, $email)
    {
        $slug = '';
        if (function_exists('sa_slug')) {
            $slug = sa_slug($nome);
        }
        if ($slug === '') {
            $texto = function_exists('mb_strtolower') ? mb_strtolower((string) $nome, 'UTF-8') : strtolower((string) $nome);
            $texto = strtr($texto, array(
                'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ç' => 'c',
                'é' => 'e', 'è' => 'e', 'ê' => 'e', 'í' => 'i', 'ñ' => 'n',
                'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u',
            ));
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $texto), '-');
        }
        if (strlen($slug) < 3) {
            $prefixo = explode('@', (string) $email);
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($prefixo[0])), '-');
        }
        if (strlen($slug) < 3) {
            $slug = 'estabelecimento';
        }
        if (strlen($slug) > 34) {
            $slug = rtrim(substr($slug, 0, 34), '-');
        }
        return $slug;
    }
}

if (!function_exists('hotmart_chave_evento')) {
    // Chave de idempotencia: id do evento Hotmart; sem ele, hash do
    // que identifica a entrega (reenvio identico cai na mesma chave).
    function hotmart_chave_evento($ext)
    {
        if (!empty($ext['evento_id'])) {
            return substr($ext['evento_id'], 0, 64);
        }
        return hash('sha256', implode('|', array(
            $ext['evento'], $ext['transacao'], $ext['assinante_codigo'],
            $ext['compra_status'], $ext['criado_em'], $ext['email'],
        )));
    }
}

// ------------------------------------------------------------
// Banco (aditivo e idempotente, mesmo padrao do _asaas.php)
// ------------------------------------------------------------

if (!function_exists('hotmart_garantir')) {
    function hotmart_garantir($pdo)
    {
        $colunas = array(
            'hotmart_subscriber_code' => "VARCHAR(64) NULL",
            'hotmart_assinatura'      => "VARCHAR(20) NULL",
            'hotmart_transaction'     => "VARCHAR(64) NULL",
            'hotmart_atualizado_em'   => "DATETIME NULL",
        );
        try {
            $existentes = $pdo->query("SHOW COLUMNS FROM `tenants`")->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (Exception $e) {
            $existentes = array();
        }
        foreach ($colunas as $coluna => $tipo) {
            if (is_array($existentes) && !in_array($coluna, $existentes, true)) {
                try {
                    $pdo->exec("ALTER TABLE `tenants` ADD COLUMN `$coluna` $tipo");
                } catch (Exception $e) {
                    // coluna criada em paralelo: ignora
                }
            }
        }
        try {
            $pdo->exec("CREATE INDEX idx_hotmart_subscriber ON tenants (hotmart_subscriber_code)");
        } catch (Exception $e) {
            // indice ja existe
        }

        // Registro de eventos: idempotencia + auditoria, SEM payload
        // bruto (nada de PII alem do necessario para rastrear).
        $pdo->exec("CREATE TABLE IF NOT EXISTS hotmart_eventos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            evento_id VARCHAR(64) NOT NULL UNIQUE,
            evento VARCHAR(60) NOT NULL,
            transacao VARCHAR(64) NULL,
            assinante_codigo VARCHAR(64) NULL,
            tenant_id INT UNSIGNED NULL,
            produto_id BIGINT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'processando',
            detalhe VARCHAR(255) NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado_em DATETIME NULL,
            KEY idx_hotmart_evento_tenant (tenant_id),
            KEY idx_hotmart_evento_transacao (transacao)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

if (!function_exists('hotmart_plano_id')) {
    // $pago=true: plano pago mais barato (PRO); false: plano gratis.
    function hotmart_plano_id($pdo, $pago)
    {
        try {
            if ($pago) {
                return (int) $pdo->query("SELECT id FROM saas_planos WHERE ativo = 'Sim' AND valor > 0 ORDER BY valor ASC LIMIT 1")->fetchColumn();
            }
            return (int) $pdo->query("SELECT id FROM saas_planos WHERE ativo = 'Sim' AND valor <= 0 ORDER BY valor ASC LIMIT 1")->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
}

if (!function_exists('hotmart_tenant_por_evento')) {
    // Ordem: codigo do assinante (estavel na recorrencia), transacao
    // ja vinculada, e-mail do comprador. Nunca cria aqui.
    function hotmart_tenant_por_evento($pdo, $ext)
    {
        $tentativas = array();
        if ($ext['assinante_codigo'] !== '') {
            $tentativas[] = array('hotmart_subscriber_code', $ext['assinante_codigo']);
        }
        if ($ext['transacao'] !== '') {
            $tentativas[] = array('hotmart_transaction', $ext['transacao']);
        }
        foreach ($tentativas as $t) {
            $q = $pdo->prepare("SELECT * FROM tenants WHERE `" . $t[0] . "` = :v LIMIT 1");
            $q->execute(array(':v' => $t[1]));
            $tenant = $q->fetch(PDO::FETCH_ASSOC);
            if ($tenant) {
                return $tenant;
            }
        }
        if ($ext['email'] !== '') {
            $q = $pdo->prepare("SELECT * FROM tenants WHERE LOWER(TRIM(email)) = :email ORDER BY id ASC LIMIT 1");
            $q->execute(array(':email' => $ext['email']));
            $tenant = $q->fetch(PDO::FETCH_ASSOC);
            if ($tenant) {
                return $tenant;
            }
        }
        return null;
    }
}

if (!function_exists('hotmart_registrar_pagamento')) {
    // Receita em saas_pagamentos, idempotente pela transacao.
    // Reaproveita as colunas asaas_* como "gateway" (prefixo hotmart:)
    // para nao criar tabela paralela de receita.
    function hotmart_registrar_pagamento($pdo, $tenant_id, $ext, $status_local, $vencimento)
    {
        if ((int) $tenant_id <= 0 || $ext['transacao'] === '') {
            return;
        }
        $referencia = substr($vencimento !== '' ? $vencimento : date('Y-m-d'), 0, 7);
        $pago_em = ($status_local === 'pago') ? date('Y-m-d H:i:s') : null;
        $q = $pdo->prepare("INSERT INTO saas_pagamentos
            (tenant_id, valor, referencia, status, pago_em, asaas_payment_id, asaas_status, asaas_link, asaas_venc, criado_em)
            VALUES (:tenant, :valor, :ref, :status, :pago, :pid, :astatus, '', :venc, NOW())
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                valor = VALUES(valor),
                pago_em = CASE WHEN VALUES(pago_em) IS NULL THEN pago_em ELSE VALUES(pago_em) END,
                asaas_status = VALUES(asaas_status),
                asaas_venc = VALUES(asaas_venc)");
        $q->bindValue(':tenant', (int) $tenant_id, PDO::PARAM_INT);
        $q->bindValue(':valor', $ext['valor']);
        $q->bindValue(':ref', $referencia);
        $q->bindValue(':status', $status_local);
        $q->bindValue(':pago', $pago_em, $pago_em === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $q->bindValue(':pid', substr('hotmart:' . $ext['transacao'], 0, 40));
        $q->bindValue(':astatus', substr($ext['evento'], 0, 30));
        $q->bindValue(':venc', $vencimento !== '' ? $vencimento : date('Y-m-d'));
        $q->execute();
    }
}

if (!function_exists('hotmart_criar_tenant')) {
    // Comprador novo: cria estabelecimento PRO ja ativo, subdominio,
    // banco do cliente e e-mail de boas-vindas (mesmos passos do
    // assinar-salvar.php). Senha inicial aleatoria: o comprador
    // define a dele em sistema/recuperar-senha.php pelo e-mail da
    // compra. Devolve a linha do tenant ou null.
    function hotmart_criar_tenant($pdo, $ext, $plano_pro, $acesso_ate)
    {
        if (function_exists('bb_tenant_garantir_colunas')) {
            try {
                bb_tenant_garantir_colunas($pdo);
            } catch (Exception $e) {
                // segue: colunas base ja existem em producao
            }
        }

        $nome = $ext['nome'] !== '' ? $ext['nome'] : $ext['email'];
        $base = hotmart_slug_base($ext['nome'], $ext['email']);
        $slug = '';
        for ($i = 0; $i < 100; $i++) {
            $candidato = ($i === 0) ? $base : $base . '-' . ($i + 1);
            if (strlen($candidato) > 40) {
                $candidato = rtrim(substr($candidato, 0, 40), '-');
            }
            if (function_exists('bb_slug_motivo')) {
                if (bb_slug_motivo($pdo, $candidato, 0) === '') {
                    $slug = $candidato;
                    break;
                }
                continue;
            }
            $q = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE slug = :slug");
            $q->execute(array(':slug' => $candidato));
            if ((int) $q->fetchColumn() === 0) {
                $slug = $candidato;
                break;
            }
        }
        if ($slug === '') {
            $slug = $base . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $senha_temporaria = bin2hex(random_bytes(12));
        $senha_hash = function_exists('bb_hash_senha')
            ? bb_hash_senha($senha_temporaria)
            : password_hash($senha_temporaria, PASSWORD_DEFAULT);
        $token = bin2hex(random_bytes(24));
        $documento = in_array(strlen($ext['documento']), array(11, 14), true) ? $ext['documento'] : null;

        $q = $pdo->prepare("INSERT INTO tenants
            (slug, nome, email, telefone, cpf_cnpj, segmento, plano_id, status, vencimento,
             senha_crip, token, origem, hotmart_subscriber_code, hotmart_assinatura,
             hotmart_transaction, hotmart_atualizado_em, criado_em)
            VALUES (:slug, :nome, :email, :telefone, :cpf, 'barbearia', :plano, 'ativo', :venc,
             :senha, :token, 'hotmart', :assinante, 'ativa', :transacao, NOW(), NOW())");
        $q->bindValue(':slug', $slug);
        $q->bindValue(':nome', substr($nome, 0, 100));
        $q->bindValue(':email', $ext['email']);
        $q->bindValue(':telefone', substr($ext['telefone'], 0, 20));
        $q->bindValue(':cpf', $documento, $documento === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $q->bindValue(':plano', (int) $plano_pro, PDO::PARAM_INT);
        $q->bindValue(':venc', $acesso_ate);
        $q->bindValue(':senha', $senha_hash);
        $q->bindValue(':token', $token);
        $q->bindValue(':assinante', $ext['assinante_codigo'] !== '' ? $ext['assinante_codigo'] : null,
            $ext['assinante_codigo'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $q->bindValue(':transacao', $ext['transacao'] !== '' ? $ext['transacao'] : null,
            $ext['transacao'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $q->execute();
        $tenant_id = (int) $pdo->lastInsertId();

        // Subdominio (nunca rouba hostname de outro estabelecimento)
        if (defined('SA_DOMINIO_BASE')) {
            try {
                $dom = $pdo->prepare("INSERT INTO tenant_dominios (hostname, tenant_id, tipo, verificado_em)
                    VALUES (:host, :id, 'subdominio', NOW())
                    ON DUPLICATE KEY UPDATE tipo = IF(tenant_id = VALUES(tenant_id), 'subdominio', tipo)");
                $dom->bindValue(':host', $slug . '.' . SA_DOMINIO_BASE);
                $dom->bindValue(':id', $tenant_id, PDO::PARAM_INT);
                $dom->execute();
            } catch (Exception $e) {
                error_log('hotmart: subdominio do tenant ' . $tenant_id . ' nao registrado: ' . $e->getMessage());
            }
        }

        try {
            if (function_exists('bb_tenant_provisionar')) {
                bb_tenant_provisionar($pdo, $tenant_id);
            }
        } catch (Exception $e) {
            error_log('hotmart: provisionamento do tenant ' . $tenant_id . ' falhou: ' . $e->getMessage());
        }
        try {
            if (function_exists('bb_tenant_sincronizar_admin')) {
                bb_tenant_sincronizar_admin($pdo, $tenant_id, $senha_hash, $ext['email']);
            }
        } catch (Exception $e) {
            error_log('hotmart: admin do tenant ' . $tenant_id . ' nao sincronizado: ' . $e->getMessage());
        }

        $q = $pdo->prepare("SELECT * FROM tenants WHERE id = :id LIMIT 1");
        $q->execute(array(':id' => $tenant_id));
        return $q->fetch(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('hotmart_boas_vindas')) {
    function hotmart_boas_vindas($pdo, $tenant_id)
    {
        try {
            $arquivo = __DIR__ . '/../sistema/email.php';
            if (is_readable($arquivo)) {
                require_once($arquivo);
            }
            if (function_exists('bb_boas_vindas_enviar')) {
                bb_boas_vindas_enviar($pdo, (int) $tenant_id);
            }
        } catch (Exception $e) {
            error_log('hotmart: boas-vindas do tenant ' . (int) $tenant_id . ' falhou: ' . $e->getMessage());
        }
    }
}

if (!function_exists('hotmart_tem_asaas_ativo')) {
    // Quem tambem paga pelo Asaas nao perde o PRO por evento Hotmart.
    function hotmart_tem_asaas_ativo($tenant)
    {
        return isset($tenant['asaas_assinatura'])
            && strtolower(trim((string) $tenant['asaas_assinatura'])) === 'ativa'
            && !empty($tenant['asaas_subscription_id']);
    }
}

if (!function_exists('hotmart_rebaixar_free')) {
    // Cai para o plano gratis mantendo dados e login. Nao rebaixa
    // quem tem assinatura Asaas ativa (so registra o estado Hotmart).
    function hotmart_rebaixar_free($pdo, $tenant, $estado_hotmart)
    {
        $tenant_id = (int) $tenant['id'];
        if (hotmart_tem_asaas_ativo($tenant)) {
            $q = $pdo->prepare("UPDATE tenants SET hotmart_assinatura = :estado, hotmart_atualizado_em = NOW() WHERE id = :id");
            $q->execute(array(':estado' => $estado_hotmart, ':id' => $tenant_id));
            return false;
        }
        $plano_free = hotmart_plano_id($pdo, false);
        $sql = "UPDATE tenants SET status = 'trial', hotmart_assinatura = :estado, hotmart_atualizado_em = NOW()";
        if ($plano_free > 0) {
            $sql .= ", plano_id = :plano";
        }
        $sql .= " WHERE id = :id";
        $q = $pdo->prepare($sql);
        $q->bindValue(':estado', $estado_hotmart);
        $q->bindValue(':id', $tenant_id, PDO::PARAM_INT);
        if ($plano_free > 0) {
            $q->bindValue(':plano', $plano_free, PDO::PARAM_INT);
        }
        $q->execute();
        return true;
    }
}

if (!function_exists('hotmart_ativar')) {
    function hotmart_ativar($pdo, $ext, $cfg)
    {
        if ($ext['email'] === '' || !filter_var($ext['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('compra aprovada sem e-mail valido do comprador');
        }
        $acesso_ate = hotmart_acesso_ate($ext);
        $plano_pro = hotmart_plano_id($pdo, true);
        if ($plano_pro <= 0) {
            throw new Exception('plano pago nao encontrado em saas_planos');
        }

        // Preco divergente nao trava a venda (cupom/oferta), mas fica
        // registrado: produto certo + hottok valido e o que libera.
        if ($ext['valor'] > 0 && $cfg['valor'] > 0 && $ext['moeda'] === 'BRL'
            && abs($ext['valor'] - $cfg['valor']) > 0.01) {
            error_log('hotmart: transacao ' . $ext['transacao'] . ' com valor ' . $ext['valor']
                . ' diferente do esperado ' . $cfg['valor'] . ' (acesso liberado mesmo assim).');
        }

        $tenant = hotmart_tenant_por_evento($pdo, $ext);
        $criado = false;
        if (!$tenant) {
            $tenant = hotmart_criar_tenant($pdo, $ext, $plano_pro, $acesso_ate);
            $criado = true;
            if (!$tenant) {
                throw new Exception('nao foi possivel criar o estabelecimento');
            }
        }

        $tenant_id = (int) $tenant['id'];
        // Vencimento nunca retrocede (renovacao antecipada, Asaas etc.)
        $q = $pdo->prepare("UPDATE tenants
            SET status = 'ativo', plano_id = :plano,
                vencimento = GREATEST(COALESCE(vencimento, :venc1), :venc2),
                hotmart_assinatura = 'ativa',
                hotmart_subscriber_code = COALESCE(NULLIF(:assinante, ''), hotmart_subscriber_code),
                hotmart_transaction = COALESCE(NULLIF(:transacao, ''), hotmart_transaction),
                hotmart_atualizado_em = NOW()
            WHERE id = :id");
        $q->bindValue(':plano', $plano_pro, PDO::PARAM_INT);
        $q->bindValue(':venc1', $acesso_ate);
        $q->bindValue(':venc2', $acesso_ate);
        $q->bindValue(':assinante', $ext['assinante_codigo']);
        $q->bindValue(':transacao', $ext['transacao']);
        $q->bindValue(':id', $tenant_id, PDO::PARAM_INT);
        $q->execute();

        hotmart_registrar_pagamento($pdo, $tenant_id, $ext, 'pago', $acesso_ate);

        try {
            if (function_exists('bb_tenant_provisionar')) {
                bb_tenant_provisionar($pdo, $tenant_id);
            }
        } catch (Exception $e) {
            error_log('hotmart: provisionamento do tenant ' . $tenant_id . ' falhou: ' . $e->getMessage());
        }
        hotmart_boas_vindas($pdo, $tenant_id);

        return array('tenant_id' => $tenant_id, 'criado' => $criado, 'acesso_ate' => $acesso_ate);
    }
}

if (!function_exists('hotmart_processar')) {
    // Ponto unico do webhook. Devolve array(http, mensagem, acao,
    // tenant_id, duplicado). Erro de banco/processamento => http 500
    // para a Hotmart reenviar; o reenvio nao duplica (hotmart_eventos).
    function hotmart_processar($pdo, $payload)
    {
        $cfg = hotmart_config();
        $ext = hotmart_extrair($payload);
        $acao = hotmart_acao($ext['evento']);
        $chave = hotmart_chave_evento($ext);

        hotmart_garantir($pdo);

        // Reivindica o evento (idempotencia)
        $reivindicado = false;
        try {
            $q = $pdo->prepare("INSERT INTO hotmart_eventos
                (evento_id, evento, transacao, assinante_codigo, produto_id, status, atualizado_em)
                VALUES (:eid, :evento, :transacao, :assinante, :produto, 'processando', NOW())");
            $q->bindValue(':eid', $chave);
            $q->bindValue(':evento', substr($ext['evento'], 0, 60));
            $q->bindValue(':transacao', $ext['transacao'] !== '' ? $ext['transacao'] : null,
                $ext['transacao'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->bindValue(':assinante', $ext['assinante_codigo'] !== '' ? $ext['assinante_codigo'] : null,
                $ext['assinante_codigo'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->bindValue(':produto', $ext['produto_id'], PDO::PARAM_INT);
            $q->execute();
            $reivindicado = true;
        } catch (PDOException $e) {
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }
        }

        if (!$reivindicado) {
            $q = $pdo->prepare("SELECT status, tenant_id,
                    (atualizado_em IS NOT NULL AND atualizado_em < DATE_SUB(NOW(), INTERVAL 5 MINUTE)) AS parado
                FROM hotmart_eventos WHERE evento_id = :eid LIMIT 1");
            $q->execute(array(':eid' => $chave));
            $anterior = $q->fetch(PDO::FETCH_ASSOC);
            if ($anterior && in_array($anterior['status'], array('processado', 'ignorado'), true)) {
                return array('http' => 200, 'mensagem' => 'Evento duplicado, ja processado.',
                    'acao' => $acao, 'tenant_id' => (int) $anterior['tenant_id'], 'duplicado' => true);
            }
            if ($anterior && $anterior['status'] === 'processando' && empty($anterior['parado'])) {
                // Outra entrega esta processando agora: pede reenvio.
                return array('http' => 500, 'mensagem' => 'Evento em processamento, reenvie.',
                    'acao' => $acao, 'tenant_id' => 0, 'duplicado' => true);
            }
            // Erro anterior ou processamento parado: assume o evento.
            $q = $pdo->prepare("UPDATE hotmart_eventos SET status = 'processando', atualizado_em = NOW()
                WHERE evento_id = :eid AND (status = 'erro'
                    OR (status = 'processando' AND atualizado_em < DATE_SUB(NOW(), INTERVAL 5 MINUTE)))");
            $q->execute(array(':eid' => $chave));
            if ($q->rowCount() === 0) {
                return array('http' => 500, 'mensagem' => 'Evento em processamento, reenvie.',
                    'acao' => $acao, 'tenant_id' => 0, 'duplicado' => true);
            }
        }

        $tenant_id = 0;
        $detalhe = '';
        try {
            if ($cfg['produto_id'] > 0 && $ext['produto_id'] !== $cfg['produto_id']) {
                // Mesma conta vende outros produtos: nao e o Beauty PRO.
                $detalhe = 'produto ' . $ext['produto_id'] . ' ignorado';
                $q = $pdo->prepare("UPDATE hotmart_eventos SET status = 'ignorado', detalhe = :d, atualizado_em = NOW() WHERE evento_id = :eid");
                $q->execute(array(':d' => $detalhe, ':eid' => $chave));
                return array('http' => 200, 'mensagem' => 'Produto ignorado.',
                    'acao' => 'ignorar', 'tenant_id' => 0, 'duplicado' => false);
            }

            if ($acao === 'ativar') {
                $r = hotmart_ativar($pdo, $ext, $cfg);
                $tenant_id = $r['tenant_id'];
                $detalhe = ($r['criado'] ? 'estabelecimento criado' : 'estabelecimento liberado')
                    . ', acesso ate ' . $r['acesso_ate'];
            } elseif ($acao === 'ignorar') {
                $detalhe = 'evento informativo';
            } else {
                $tenant = hotmart_tenant_por_evento($pdo, $ext);
                if (!$tenant) {
                    // Atraso/cancelamento/reembolso sem cadastro: nada a
                    // revogar (compra nunca liberou ou e-mail divergente).
                    $detalhe = 'sem estabelecimento correspondente';
                    error_log('hotmart: ' . $ext['evento'] . ' transacao ' . $ext['transacao']
                        . ' sem estabelecimento correspondente.');
                } else {
                    $tenant_id = (int) $tenant['id'];
                    if ($acao === 'atraso') {
                        $decisao = hotmart_decisao_atraso(
                            isset($tenant['vencimento']) ? $tenant['vencimento'] : '',
                            $cfg['graca_dias']
                        );
                        if ($decisao === 'graca') {
                            $q = $pdo->prepare("UPDATE tenants SET hotmart_assinatura = 'atrasada', hotmart_atualizado_em = NOW() WHERE id = :id");
                            $q->execute(array(':id' => $tenant_id));
                            $detalhe = 'atraso dentro da graca de ' . $cfg['graca_dias'] . ' dias';
                        } else {
                            hotmart_rebaixar_free($pdo, $tenant, 'suspensa');
                            $detalhe = 'atraso alem da graca: caiu para o gratis';
                        }
                        hotmart_registrar_pagamento($pdo, $tenant_id, $ext, 'pendente',
                            isset($tenant['vencimento']) ? (string) $tenant['vencimento'] : '');
                    } elseif ($acao === 'cancelamento') {
                        $vencimento = isset($tenant['vencimento']) ? (string) $tenant['vencimento'] : '';
                        if ($vencimento !== '' && $vencimento < date('Y-m-d')) {
                            hotmart_rebaixar_free($pdo, $tenant, 'encerrada');
                            $detalhe = 'cancelamento com ciclo ja vencido: caiu para o gratis';
                        } else {
                            // Mantem o ciclo pago; reconciliador rebaixa no vencimento.
                            $q = $pdo->prepare("UPDATE tenants SET hotmart_assinatura = 'cancelada', hotmart_atualizado_em = NOW() WHERE id = :id");
                            $q->execute(array(':id' => $tenant_id));
                            $detalhe = 'cancelamento registrado, acesso ate ' . $vencimento;
                        }
                    } elseif ($acao === 'revogar') {
                        $rebaixou = hotmart_rebaixar_free($pdo, $tenant, 'revogada');
                        hotmart_registrar_pagamento($pdo, $tenant_id, $ext, 'estornado',
                            isset($tenant['vencimento']) ? (string) $tenant['vencimento'] : '');
                        $detalhe = $rebaixou
                            ? 'reembolso/chargeback: PRO revogado, caiu para o gratis'
                            : 'reembolso/chargeback registrado, PRO mantido pelo Asaas';
                    } elseif ($acao === 'atualizar_vencimento') {
                        if ($ext['proxima_cobranca'] !== ''
                            && isset($tenant['hotmart_assinatura'])
                            && in_array($tenant['hotmart_assinatura'], array('ativa', 'atrasada'), true)) {
                            $q = $pdo->prepare("UPDATE tenants SET vencimento = :venc, hotmart_atualizado_em = NOW() WHERE id = :id");
                            $q->execute(array(':venc' => $ext['proxima_cobranca'], ':id' => $tenant_id));
                            $detalhe = 'vencimento atualizado para ' . $ext['proxima_cobranca'];
                        } else {
                            $detalhe = 'atualizacao de cobranca sem efeito';
                        }
                    }
                }
            }
        } catch (Exception $e) {
            try {
                $q = $pdo->prepare("UPDATE hotmart_eventos SET status = 'erro', detalhe = :d, atualizado_em = NOW() WHERE evento_id = :eid");
                $q->execute(array(':d' => substr($e->getMessage(), 0, 255), ':eid' => $chave));
            } catch (Exception $e2) {
                // mantem o erro original
            }
            error_log('hotmart: falha ao processar ' . $ext['evento'] . ' transacao '
                . $ext['transacao'] . ': ' . $e->getMessage());
            return array('http' => 500, 'mensagem' => 'Falha ao processar o evento.',
                'acao' => $acao, 'tenant_id' => $tenant_id, 'duplicado' => false);
        }

        $status_final = ($acao === 'ignorar') ? 'ignorado' : 'processado';
        $q = $pdo->prepare("UPDATE hotmart_eventos SET status = :status, tenant_id = :tenant, detalhe = :d, atualizado_em = NOW() WHERE evento_id = :eid");
        $q->bindValue(':status', $status_final);
        $q->bindValue(':tenant', $tenant_id > 0 ? $tenant_id : null,
            $tenant_id > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $q->bindValue(':d', substr($detalhe, 0, 255));
        $q->bindValue(':eid', $chave);
        $q->execute();

        return array('http' => 200, 'mensagem' => 'Evento processado.',
            'acao' => $acao, 'tenant_id' => $tenant_id, 'duplicado' => false);
    }
}

if (!function_exists('hotmart_reconciliar')) {
    // Transicoes por tempo que nenhum evento avisa na hora certa:
    // atraso alem da graca e cancelamento com ciclo vencido caem
    // para o gratis. Rodar 1x/dia (superadmin/hotmart-reconciliar.php).
    function hotmart_reconciliar($pdo, $hoje = '')
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $hoje)) {
            $hoje = date('Y-m-d');
        }
        $cfg = hotmart_config();
        hotmart_garantir($pdo);
        $resultado = array('atraso_rebaixados' => 0, 'cancelamento_rebaixados' => 0);

        $q = $pdo->prepare("SELECT * FROM tenants WHERE hotmart_assinatura = 'atrasada'");
        $q->execute();
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $tenant) {
            $decisao = hotmart_decisao_atraso(
                isset($tenant['vencimento']) ? $tenant['vencimento'] : '',
                $cfg['graca_dias'],
                $hoje
            );
            if ($decisao === 'rebaixar' && hotmart_rebaixar_free($pdo, $tenant, 'suspensa')) {
                $resultado['atraso_rebaixados']++;
            }
        }

        $q = $pdo->prepare("SELECT * FROM tenants
            WHERE hotmart_assinatura = 'cancelada' AND vencimento IS NOT NULL AND vencimento < :hoje");
        $q->execute(array(':hoje' => $hoje));
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $tenant) {
            if (hotmart_rebaixar_free($pdo, $tenant, 'encerrada')) {
                $resultado['cancelamento_rebaixados']++;
            }
        }

        return $resultado;
    }
}
