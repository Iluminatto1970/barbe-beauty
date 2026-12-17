<?php
// ============================================================
// CADASTRO DE ALIADO (publico)
// Quem capta barbearias/saloes para o Barbearia PRO ganha 30%
// da venda e de cada mensalidade, via split do Asaas.
// O cadastro nasce PENDENTE: so recebe depois de aprovado pelo
// Iluminatto no superadmin e com o walletId cadastrado.
// ============================================================
require_once(__DIR__ . '/superadmin/_auth.php');
require_once(__DIR__ . '/superadmin/_asaas.php');
sa_garantir_tabelas($pdo);
asaas_garantir_colunas($pdo);

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) @$_POST['csrf'];
    if (empty($_SESSION['aliado_csrf']) || !hash_equals($_SESSION['aliado_csrf'], $csrf)) {
        $erro = 'Sessão expirada. Envie o formulário novamente.';
    } elseif (!empty($_POST['site'])) {
        // honeypot anti-spam: robo preencheu o campo invisivel
        $sucesso = 'Cadastro recebido.';
    } else {
        $nome = trim((string) @$_POST['nome']);
        $email = trim((string) @$_POST['email']);
        $telefone = trim((string) @$_POST['telefone']);
        $cpf_cnpj = preg_replace('/\D+/', '', (string) @$_POST['cpf_cnpj']);
        $wallet = trim((string) @$_POST['wallet_id']);

        if (mb_strlen($nome) < 3) {
            $erro = 'Informe seu nome.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe um e-mail válido.';
        } elseif ($wallet !== '' && !bb_aliado_wallet_valido($wallet)) {
            $erro = 'walletId inválido: é o UUID da sua conta Asaas (pode deixar vazio e enviar depois).';
        } else {
            $codigo = bb_aliado_gerar_codigo($pdo, $nome);
            try {
                $q = $pdo->prepare("INSERT INTO saas_aliados
                    (nome, email, telefone, cpf_cnpj, codigo, wallet_id, percentual, status)
                    VALUES (:nome, :email, :telefone, :cpf, :codigo, :wallet, :percentual, 'pendente')");
                $q->bindValue(':nome', $nome);
                $q->bindValue(':email', $email);
                $q->bindValue(':telefone', $telefone !== '' ? $telefone : null, $telefone !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $q->bindValue(':cpf', $cpf_cnpj !== '' ? $cpf_cnpj : null, $cpf_cnpj !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $q->bindValue(':codigo', $codigo);
                $q->bindValue(':wallet', $wallet !== '' ? $wallet : null, $wallet !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $q->bindValue(':percentual', BB_ALIADO_PERCENTUAL_PADRAO);
                $q->execute();
                unset($_SESSION['aliado_csrf']);
                $sucesso = 'Cadastro recebido! Seu código de captação é "' . $codigo . '". '
                    . 'Ele passa a valer depois da aprovação. Guarde seu link: '
                    . 'https://beautypro.site/assinar.php?aliado=' . $codigo;
            } catch (PDOException $e) {
                $erro = ((string) $e->getCode() === '23000')
                    ? 'Já existe um cadastro de aliado com este e-mail. Fale com o suporte.'
                    : 'Não foi possível concluir o cadastro agora. Tente novamente.';
            }
        }
    }
}

$csrf = bin2hex(random_bytes(16));
$_SESSION['aliado_csrf'] = $csrf;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Seja um aliado · Barbearia PRO</title>
  <link rel="stylesheet" href="superadmin/css/superadmin.css">
</head>
<body>
  <div class="wrap" style="max-width:640px">
    <div class="brand" style="margin:18px 0">⚙️ <strong>Barbearia PRO</strong><span class="muted">programa de aliados</span></div>
    <h1>Ganhe 30% indicando barbearias e salões</h1>
    <p class="sub">Você indica o Barbearia PRO (R$ 54,90/mês) com o seu link. Quando o estabelecimento assina,
    você ganha <strong>30% da venda e 30% de cada mensalidade</strong>, repassado automaticamente pelo Asaas
    (percentual sobre o valor líquido da cobrança) para a sua conta Asaas.</p>
    <p class="sub">Para receber, você precisa ter uma conta no Asaas e informar o <strong>walletId</strong> dela.
    O cadastro passa por aprovação antes de o link começar a valer.</p>

    <?php if ($erro !== '') { ?><div class="aviso erro"><?php echo sa_e($erro); ?></div><?php } ?>
    <?php if ($sucesso !== '') { ?><div class="aviso ok"><?php echo sa_e($sucesso); ?></div><?php } ?>

    <?php if ($sucesso === '') { ?>
    <form method="post" class="painel">
      <input type="hidden" name="csrf" value="<?php echo sa_e($csrf); ?>">
      <input type="text" name="site" value="" tabindex="-1" autocomplete="off" style="display:none">
      <div class="campo">
        <label for="nome">Seu nome</label>
        <input type="text" id="nome" name="nome" required maxlength="100" value="<?php echo sa_e(isset($_POST['nome']) ? $_POST['nome'] : ''); ?>">
      </div>
      <div class="campo">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required maxlength="120" value="<?php echo sa_e(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
      </div>
      <div class="campo">
        <label for="telefone">WhatsApp</label>
        <input type="text" id="telefone" name="telefone" maxlength="20" placeholder="(81) 99999-9999" value="<?php echo sa_e(isset($_POST['telefone']) ? $_POST['telefone'] : ''); ?>">
      </div>
      <div class="campo">
        <label for="cpf_cnpj">CPF ou CNPJ</label>
        <input type="text" id="cpf_cnpj" name="cpf_cnpj" maxlength="20" value="<?php echo sa_e(isset($_POST['cpf_cnpj']) ? $_POST['cpf_cnpj'] : ''); ?>">
      </div>
      <div class="campo">
        <label for="wallet_id">walletId da sua conta Asaas (se já tiver)</label>
        <input type="text" id="wallet_id" name="wallet_id" maxlength="64" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" value="<?php echo sa_e(isset($_POST['wallet_id']) ? $_POST['wallet_id'] : ''); ?>">
        <small class="muted">Sem walletId o split não é pago. Pode deixar vazio e enviar depois.</small>
      </div>
      <div class="acoes-form">
        <button class="btn" type="submit">Quero ser aliado</button>
      </div>
    </form>
    <?php } ?>
  </div>
</body>
</html>
