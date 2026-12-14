<?php
// ============================================================
// ALIADOS - aprovacao e gestao (superadmin)
// Quem capta o cliente ganha 30% da venda e de cada mensalidade
// via split do Asaas, mas SO depois de aprovado aqui e com o
// walletId da conta Asaas do aliado cadastrado.
// ============================================================
require_once(__DIR__ . '/_auth.php');
require_once(__DIR__ . '/_asaas.php');
sa_exigir_login();
sa_garantir_tabelas($pdo);
asaas_garantir_colunas($pdo);

if (empty($_SESSION['aliados_csrf'])) {
    $_SESSION['aliados_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['aliados_csrf'];

function aliados_voltar($tipo, $mensagem)
{
    header('Location: aliados.php?' . $tipo . '=' . urlencode($mensagem));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) @$_POST['csrf'])) {
        aliados_voltar('erro', 'Sessão expirada. Tente novamente.');
    }
    $acao = (string) @$_POST['acao'];

    if ($acao === 'criar') {
        $nome = trim((string) @$_POST['nome']);
        $email = trim((string) @$_POST['email']);
        $telefone = trim((string) @$_POST['telefone']);
        $cpf_cnpj = preg_replace('/\D+/', '', (string) @$_POST['cpf_cnpj']);
        $wallet = trim((string) @$_POST['wallet_id']);
        $percentual = (float) str_replace(',', '.', (string) @$_POST['percentual']);
        if ($percentual <= 0 || $percentual > 100) {
            $percentual = BB_ALIADO_PERCENTUAL_PADRAO;
        }
        if (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            aliados_voltar('erro', 'Informe nome e e-mail válidos do aliado.');
        }
        if ($wallet !== '' && !bb_aliado_wallet_valido($wallet)) {
            aliados_voltar('erro', 'walletId inválido: é o UUID da conta Asaas do aliado.');
        }
        $codigo = bb_aliado_codigo_normalizar(@$_POST['codigo']);
        if ($codigo === '') {
            $codigo = bb_aliado_gerar_codigo($pdo, $nome);
        } elseif (bb_aliado_por_codigo($pdo, $codigo)) {
            aliados_voltar('erro', 'Este código já está em uso por outro aliado.');
        }
        // Cadastro feito pelo Iluminatto ja nasce aprovado se ele marcar.
        $aprovado = !empty($_POST['aprovar']);
        try {
            $q = $pdo->prepare("INSERT INTO saas_aliados
                (nome, email, telefone, cpf_cnpj, codigo, wallet_id, percentual, status, aprovado_em)
                VALUES (:nome, :email, :telefone, :cpf, :codigo, :wallet, :percentual, :status, :aprovado_em)");
            $q->bindValue(':nome', $nome);
            $q->bindValue(':email', $email);
            $q->bindValue(':telefone', $telefone !== '' ? $telefone : null, $telefone !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->bindValue(':cpf', $cpf_cnpj !== '' ? $cpf_cnpj : null, $cpf_cnpj !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->bindValue(':codigo', $codigo);
            $q->bindValue(':wallet', $wallet !== '' ? $wallet : null, $wallet !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->bindValue(':percentual', $percentual);
            $q->bindValue(':status', $aprovado ? 'aprovado' : 'pendente');
            $q->bindValue(':aprovado_em', $aprovado ? date('Y-m-d H:i:s') : null, $aprovado ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $q->execute();
        } catch (PDOException $e) {
            aliados_voltar('erro', ((string) $e->getCode() === '23000')
                ? 'Já existe aliado com este e-mail ou código.'
                : 'Não foi possível cadastrar o aliado agora.');
        }
        aliados_voltar('ok', 'Aliado cadastrado. Link de captação: assinar.php?aliado=' . $codigo
            . ($aprovado ? ' (aprovado)' : ' (pendente de aprovação)'));
    }

    $id = (int) @$_POST['id'];
    if ($id <= 0) {
        aliados_voltar('erro', 'Aliado inválido.');
    }

    if ($acao === 'status') {
        $status = (string) @$_POST['status'];
        if (!in_array($status, array('pendente', 'aprovado', 'rejeitado', 'suspenso'), true)) {
            aliados_voltar('erro', 'Status inválido.');
        }
        $q = $pdo->prepare("UPDATE saas_aliados SET status = :status,
            aprovado_em = IF(:status2 = 'aprovado' AND aprovado_em IS NULL, NOW(), aprovado_em),
            atualizado_em = NOW() WHERE id = :id");
        $q->bindValue(':status', $status);
        $q->bindValue(':status2', $status);
        $q->bindValue(':id', $id, PDO::PARAM_INT);
        $q->execute();
        aliados_voltar('ok', 'Aliado ' . $status . '.'
            . ($status === 'aprovado' ? ' O split passa a valer nas novas assinaturas captadas (com walletId cadastrado).' : ''));
    }

    if ($acao === 'wallet') {
        $wallet = trim((string) @$_POST['wallet_id']);
        $percentual = (float) str_replace(',', '.', (string) @$_POST['percentual']);
        if ($wallet !== '' && !bb_aliado_wallet_valido($wallet)) {
            aliados_voltar('erro', 'walletId inválido: é o UUID da conta Asaas do aliado.');
        }
        if ($percentual <= 0 || $percentual > 100) {
            aliados_voltar('erro', 'Percentual precisa ficar entre 0 e 100.');
        }
        $q = $pdo->prepare("UPDATE saas_aliados SET wallet_id = :wallet, percentual = :percentual, atualizado_em = NOW() WHERE id = :id");
        $q->bindValue(':wallet', $wallet !== '' ? $wallet : null, $wallet !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $q->bindValue(':percentual', $percentual);
        $q->bindValue(':id', $id, PDO::PARAM_INT);
        $q->execute();
        aliados_voltar('ok', $wallet === ''
            ? 'walletId removido: split desligado até cadastrar um novo.'
            : 'walletId salvo. Split pronto para as próximas assinaturas captadas.');
    }

    if ($acao === 'aplicar_split') {
        // Aplica o split nas assinaturas ja existentes dos clientes
        // captados por este aliado (vale das proximas cobrancas).
        $q = $pdo->prepare("SELECT * FROM tenants
            WHERE aliado_id = :id AND asaas_subscription_id IS NOT NULL AND asaas_subscription_id <> ''
              AND (asaas_assinatura IS NULL OR asaas_assinatura <> 'cancelada')");
        $q->bindValue(':id', $id, PDO::PARAM_INT);
        $q->execute();
        $tenants = $q->fetchAll(PDO::FETCH_ASSOC);
        if (count($tenants) === 0) {
            aliados_voltar('erro', 'Nenhum cliente captado com assinatura ativa para aplicar o split.');
        }
        $ok = 0;
        $falhas = array();
        foreach ($tenants as $tenant) {
            $r = asaas_aplicar_split_tenant($pdo, $tenant);
            if ($r['ok']) {
                $ok++;
            } else {
                $falhas[] = $tenant['nome'] . ': ' . $r['erro'];
            }
        }
        aliados_voltar($ok > 0 ? 'ok' : 'erro',
            'Split aplicado em ' . $ok . ' assinatura(s).'
            . ($falhas ? ' Falhas: ' . implode(' | ', $falhas) : ''));
    }

    aliados_voltar('erro', 'Ação desconhecida.');
}

$aliados = $pdo->query("SELECT a.*,
        (SELECT COUNT(*) FROM tenants t WHERE t.aliado_id = a.id) AS captados,
        (SELECT COUNT(*) FROM tenants t WHERE t.aliado_id = a.id AND t.status = 'ativo') AS ativos
    FROM saas_aliados a
    ORDER BY FIELD(a.status, 'pendente', 'aprovado', 'suspenso', 'rejeitado'), a.id DESC")
    ->fetchAll(PDO::FETCH_ASSOC);

$base_link = 'https://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'beautypro.site') . '/assinar.php?aliado=';

sa_topo('Aliados');
?>
    <h1>Aliados</h1>
    <p class="sub">Quem capta o cliente ganha <strong>30%</strong> da venda e de cada mensalidade, via split do Asaas
    (percentual sobre o valor líquido da cobrança, depois das taxas do Asaas).
    O split só é aplicado com o aliado <strong>aprovado</strong> e com o <strong>walletId</strong> da conta Asaas dele cadastrado.
    Sem isso, a assinatura é criada normal, sem split.</p>

    <?php if (!empty($_GET['ok'])) { ?><div class="aviso ok"><?php echo sa_e($_GET['ok']); ?></div><?php } ?>
    <?php if (!empty($_GET['erro'])) { ?><div class="aviso erro"><?php echo sa_e($_GET['erro']); ?></div><?php } ?>

    <div class="painel">
        <h2 style="margin-top:0">Cadastrar aliado</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?php echo sa_e($csrf); ?>">
            <input type="hidden" name="acao" value="criar">
            <div class="campo"><label>Nome</label><input type="text" name="nome" required maxlength="100"></div>
            <div class="campo"><label>E-mail</label><input type="email" name="email" required maxlength="120"></div>
            <div class="campo"><label>WhatsApp</label><input type="text" name="telefone" maxlength="20" placeholder="(81) 99999-9999"></div>
            <div class="campo"><label>CPF/CNPJ</label><input type="text" name="cpf_cnpj" maxlength="20"></div>
            <div class="campo"><label>Código do link (vazio = gerar do nome)</label>
                <input type="text" name="codigo" maxlength="40" placeholder="ex.: joao-silva"></div>
            <div class="campo"><label>walletId da conta Asaas do aliado (pode preencher depois)</label>
                <input type="text" name="wallet_id" maxlength="64" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
            <div class="campo"><label>Percentual (%)</label>
                <input type="text" name="percentual" value="30" maxlength="6"></div>
            <div class="campo"><label><input type="checkbox" name="aprovar" value="1"> Já aprovar (split ativo assim que houver walletId)</label></div>
            <div class="acoes-form"><button class="btn" type="submit">Cadastrar aliado</button></div>
        </form>
        <p class="muted">O aliado também pode se cadastrar sozinho em <strong>/aliado.php</strong> — nasce pendente e só recebe depois da sua aprovação aqui.</p>
    </div>

    <h2>Aliados cadastrados</h2>
    <div class="painel">
        <?php if (count($aliados) === 0) { ?>
            <p class="muted">Nenhum aliado ainda.</p>
        <?php } else { ?>
            <table>
                <thead>
                    <tr><th>Aliado</th><th>Status</th><th>Link de captação</th><th>Captados</th><th>Split</th><th>Ações</th></tr>
                </thead>
                <tbody>
                <?php foreach ($aliados as $a) { ?>
                    <tr>
                        <td><strong><?php echo sa_e($a['nome']); ?></strong><br>
                            <span class="muted"><?php echo sa_e($a['email']); ?><?php echo $a['telefone'] ? ' · ' . sa_e($a['telefone']) : ''; ?></span></td>
                        <td><?php
                            $badge = array('aprovado' => 'ok', 'pendente' => 'warn', 'suspenso' => 'warn', 'rejeitado' => 'danger');
                            echo '<span class="badge ' . (isset($badge[$a['status']]) ? $badge[$a['status']] : 'info') . '">'
                                . sa_e(ucfirst($a['status'])) . '</span>';
                        ?></td>
                        <td><code><?php echo sa_e($base_link . $a['codigo']); ?></code></td>
                        <td><?php echo (int) $a['captados']; ?> (<?php echo (int) $a['ativos']; ?> ativos)</td>
                        <td><?php echo number_format((float) $a['percentual'], 2, ',', '.'); ?>%<br>
                            <span class="muted"><?php echo !empty($a['wallet_id']) ? 'walletId ok' : 'SEM walletId'; ?></span></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="csrf" value="<?php echo sa_e($csrf); ?>">
                                <input type="hidden" name="acao" value="status">
                                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                <?php if ($a['status'] !== 'aprovado') { ?>
                                    <button class="btn pequeno" name="status" value="aprovado" type="submit">Aprovar</button>
                                <?php } ?>
                                <?php if ($a['status'] === 'pendente') { ?>
                                    <button class="btn pequeno" name="status" value="rejeitado" type="submit">Rejeitar</button>
                                <?php } ?>
                                <?php if ($a['status'] === 'aprovado') { ?>
                                    <button class="btn pequeno" name="status" value="suspenso" type="submit">Suspender</button>
                                <?php } ?>
                            </form>
                            <form method="post" style="margin-top:8px">
                                <input type="hidden" name="csrf" value="<?php echo sa_e($csrf); ?>">
                                <input type="hidden" name="acao" value="wallet">
                                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                <input type="text" name="wallet_id" maxlength="64" size="38"
                                       placeholder="walletId Asaas" value="<?php echo sa_e($a['wallet_id']); ?>">
                                <input type="text" name="percentual" maxlength="6" size="5"
                                       value="<?php echo sa_e(number_format((float) $a['percentual'], 2, '.', '')); ?>">
                                <button class="btn pequeno" type="submit">Salvar split</button>
                            </form>
                            <?php if ($a['status'] === 'aprovado' && !empty($a['wallet_id']) && (int) $a['captados'] > 0) { ?>
                            <form method="post" style="margin-top:8px">
                                <input type="hidden" name="csrf" value="<?php echo sa_e($csrf); ?>">
                                <input type="hidden" name="acao" value="aplicar_split">
                                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                <button class="btn pequeno" type="submit">Aplicar split nas assinaturas existentes</button>
                            </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
    <p class="muted">Como o aliado pega o walletId: ele precisa ter conta no Asaas. O walletId é o identificador da carteira dele
    (o Asaas mostra em Integrações/API ou a conta dele informa). Sem walletId válido, nenhum split é enviado e a venda acontece normal.</p>
<?php
sa_rodape();
