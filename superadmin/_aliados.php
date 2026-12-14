<?php
// ============================================================
// ALIADOS (quem capta o cliente ganha 30% via split do Asaas)
// ------------------------------------------------------------
// Regras (2026-12-14, decisao do Iluminatto):
//   - Aliado se cadastra (aliado.php) ou e cadastrado no painel,
//     mas SO recebe depois de APROVADO pelo Iluminatto no
//     superadmin (superadmin/aliados.php).
//   - Cada aliado tem um codigo/link de captacao:
//       https://beautypro.site/assinar.php?aliado=CODIGO
//     O cadastro do estabelecimento grava quem captou
//     (tenants.aliado_id + tenants.aliado_codigo).
//   - Split de 30% (percentual por aliado, padrao 30) aplicado
//     na assinatura Asaas: vale para a primeira cobranca (venda)
//     e para todas as mensalidades seguintes, porque o split da
//     assinatura e o template das cobrancas recorrentes.
//   - O percentual incide sobre o valor LIQUIDO da cobranca
//     (netValue, depois das taxas do Asaas), nao sobre os R$ 49
//     brutos. E assim que a API do Asaas calcula percentualValue.
//   - Split SO e enviado ao Asaas quando o aliado esta aprovado
//     E tem walletId valido cadastrado. Sem isso, a assinatura e
//     criada normal, sem split: a venda nunca trava por causa do
//     aliado. Se o Asaas recusar o split, a criacao e repetida
//     sem split (ver asaas_criar_assinatura em _asaas.php).
//   - Auto-captacao nao paga: se o e-mail do estabelecimento for
//     o mesmo do aliado, o split nao e aplicado.
// ============================================================

if (!defined('BB_ALIADO_PERCENTUAL_PADRAO')) {
    define('BB_ALIADO_PERCENTUAL_PADRAO', 30.00);
}

if (!function_exists('bb_aliados_garantir')) {
    // Cria a tabela de aliados e as colunas de captacao em tenants.
    // Idempotente e apenas aditivo: nao altera dados existentes.
    function bb_aliados_garantir($pdo)
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS saas_aliados (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(100) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            telefone VARCHAR(20) DEFAULT NULL,
            cpf_cnpj VARCHAR(20) DEFAULT NULL,
            codigo VARCHAR(40) NOT NULL UNIQUE,
            wallet_id VARCHAR(64) DEFAULT NULL,
            percentual DECIMAL(5,2) NOT NULL DEFAULT 30.00,
            status VARCHAR(20) NOT NULL DEFAULT 'pendente',
            observacao VARCHAR(255) DEFAULT NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            aprovado_em DATETIME NULL,
            atualizado_em DATETIME NULL,
            KEY idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $colunas = array(
            'aliado_id'         => "INT UNSIGNED NULL",
            'aliado_codigo'     => "VARCHAR(40) NULL",
            'split_percentual'  => "DECIMAL(5,2) NULL",
            'split_aplicado_em' => "DATETIME NULL",
        );
        try {
            $existentes = $pdo->query("SHOW COLUMNS FROM `tenants`")->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (Exception $e) {
            return;
        }
        if (!is_array($existentes)) {
            return;
        }
        foreach ($colunas as $coluna => $tipo) {
            if (!in_array($coluna, $existentes, true)) {
                try {
                    $pdo->exec("ALTER TABLE `tenants` ADD COLUMN `$coluna` $tipo");
                } catch (Exception $e) {
                    // coluna criada em paralelo: ignora
                }
            }
        }
        try {
            $pdo->exec("CREATE INDEX idx_tenant_aliado ON tenants (aliado_id)");
        } catch (Exception $e) {
            // indice ja existe
        }
    }
}

if (!function_exists('bb_aliado_codigo_normalizar')) {
    // Codigo de captacao: minusculas, letras/numeros/hifen, 3 a 40.
    // Devolve '' quando nao serve.
    function bb_aliado_codigo_normalizar($codigo)
    {
        $codigo = strtolower(trim((string) $codigo));
        $codigo = preg_replace('/[^a-z0-9\-]+/', '-', $codigo);
        $codigo = trim((string) $codigo, '-');
        if (strlen($codigo) < 3 || strlen($codigo) > 40) {
            return '';
        }
        return $codigo;
    }
}

if (!function_exists('bb_aliado_wallet_valido')) {
    // walletId do Asaas e um UUID da conta que vai receber o split.
    function bb_aliado_wallet_valido($wallet_id)
    {
        $wallet_id = trim((string) $wallet_id);
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $wallet_id);
    }
}

if (!function_exists('bb_aliado_por_codigo')) {
    function bb_aliado_por_codigo($pdo, $codigo)
    {
        $codigo = bb_aliado_codigo_normalizar($codigo);
        if ($codigo === '') {
            return null;
        }
        try {
            $q = $pdo->prepare("SELECT * FROM saas_aliados WHERE codigo = :codigo LIMIT 1");
            $q->bindValue(':codigo', $codigo);
            $q->execute();
            $aliado = $q->fetch(PDO::FETCH_ASSOC);
            return $aliado ? $aliado : null;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('bb_aliado_registrar_captura')) {
    // Grava quem captou o estabelecimento. A primeira captacao vence:
    // um tenant ja atribuido a um aliado nunca e reatribuido por um
    // link posterior. Codigo desconhecido nao grava nada.
    // Devolve o aliado encontrado (ou null).
    function bb_aliado_registrar_captura($pdo, $tenant_id, $codigo)
    {
        $tenant_id = (int) $tenant_id;
        $codigo = bb_aliado_codigo_normalizar($codigo);
        if ($tenant_id <= 0 || $codigo === '') {
            return null;
        }
        $aliado = bb_aliado_por_codigo($pdo, $codigo);
        if (!$aliado) {
            return null;
        }
        try {
            // So atribui se ainda nao houver aliado; o codigo usado
            // fica registrado para auditoria mesmo se o aliado ainda
            // estiver pendente (o split so entra apos a aprovacao).
            $q = $pdo->prepare("UPDATE tenants
                SET aliado_id = IF(aliado_id IS NULL, :aliado, aliado_id),
                    aliado_codigo = IF(aliado_codigo IS NULL OR aliado_codigo = '', :codigo, aliado_codigo)
                WHERE id = :id");
            $q->bindValue(':aliado', (int) $aliado['id'], PDO::PARAM_INT);
            $q->bindValue(':codigo', $codigo);
            $q->bindValue(':id', $tenant_id, PDO::PARAM_INT);
            $q->execute();
        } catch (Exception $e) {
            error_log('aliados: falha ao registrar captacao do tenant ' . $tenant_id . ': ' . $e->getMessage());
        }
        return $aliado;
    }
}

if (!function_exists('bb_aliado_split_para_tenant')) {
    // Decide o split de um tenant. Devolve null (sem split) ou
    // array('aliado_id' => int, 'walletId' => string,
    //       'percentualValue' => float)
    // Split exige TODOS: aliado atribuido, status aprovado,
    // walletId valido, percentual entre 0 e 100 e nao ser
    // auto-captacao (mesmo e-mail do estabelecimento).
    function bb_aliado_split_para_tenant($pdo, $tenant)
    {
        if (!is_array($tenant) || empty($tenant['aliado_id'])) {
            return null;
        }
        try {
            $q = $pdo->prepare("SELECT * FROM saas_aliados WHERE id = :id LIMIT 1");
            $q->bindValue(':id', (int) $tenant['aliado_id'], PDO::PARAM_INT);
            $q->execute();
            $aliado = $q->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
        if (!$aliado) {
            return null;
        }
        if (strtolower(trim((string) $aliado['status'])) !== 'aprovado') {
            return null;
        }
        $wallet = trim((string) (isset($aliado['wallet_id']) ? $aliado['wallet_id'] : ''));
        if (!bb_aliado_wallet_valido($wallet)) {
            return null;
        }
        $percentual = isset($aliado['percentual']) ? (float) $aliado['percentual'] : BB_ALIADO_PERCENTUAL_PADRAO;
        if ($percentual <= 0 || $percentual > 100) {
            return null;
        }
        $email_tenant = strtolower(trim((string) (isset($tenant['email']) ? $tenant['email'] : '')));
        $email_aliado = strtolower(trim((string) $aliado['email']));
        if ($email_tenant !== '' && $email_tenant === $email_aliado) {
            return null;
        }
        return array(
            'aliado_id'       => (int) $aliado['id'],
            'walletId'        => $wallet,
            'percentualValue' => round($percentual, 2),
        );
    }
}

if (!function_exists('bb_aliado_gerar_codigo')) {
    // Gera um codigo livre a partir do nome (ex.: joao-silva-7k2).
    function bb_aliado_gerar_codigo($pdo, $nome)
    {
        $base = function_exists('sa_slug') ? sa_slug($nome) : strtolower(trim((string) $nome));
        $base = bb_aliado_codigo_normalizar(substr($base, 0, 28));
        if ($base === '') {
            $base = 'aliado';
        }
        $codigo = $base;
        for ($tentativa = 0; $tentativa < 20; $tentativa++) {
            if (!bb_aliado_por_codigo($pdo, $codigo)) {
                return $codigo;
            }
            $codigo = $base . '-' . substr(bin2hex(random_bytes(3)), 0, 4);
        }
        return $base . '-' . bin2hex(random_bytes(4));
    }
}
