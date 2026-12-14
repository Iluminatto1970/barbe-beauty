<?php
// ============================================================
// LANDING DE ABERTURA
// ------------------------------------------------------------
// Pagina que carrega ANTES do site atual, em TODA visita a home:
// hero, servicos, profissionais (com foto), depoimentos e contato.
// O botao "Entrar no site" aponta para index.php?site=1. Pode ser
// vista de novo a qualquer momento em /landing.php ou /?landing=1.
//
// Segmento:
//   - site de um estabelecimento: segue SEMPRE a configuracao dele
//     (barbearia ou salao), com as imagens e textos do tema;
//   - demonstracao do SaaS: abre no salao e o visitante escolhe a
//     versao no seletor da hero (guardada no cookie bb_segmento).
// ============================================================
require_once(__DIR__ . '/sistema/conexao.php');

if (!function_exists('lp_e')) {
    function lp_e($valor)
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('lp_whats_exibicao')) {
    function lp_whats_exibicao($valor)
    {
        $valor = trim((string) $valor);
        $digitos = preg_replace('/\D+/', '', $valor);
        if (strlen($digitos) === 13 && substr($digitos, 0, 2) === '55') {
            $digitos = substr($digitos, 2);
        } elseif (strlen($digitos) === 12 && substr($digitos, 0, 2) === '55') {
            $digitos = substr($digitos, 2);
        }
        if (strlen($digitos) === 11) {
            return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
        }
        if (strlen($digitos) === 10) {
            return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
        }
        return $valor;
    }
}

if (!function_exists('lp_instagram_exibicao')) {
    function lp_instagram_exibicao($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (preg_match('~instagram\.com/([^/?#]+)~i', $url, $match)) {
            return '@' . ltrim(rawurldecode($match[1]), '@');
        }
        return $url;
    }
}

$lp_demo = bb_site_demo();

// Tema efetivo da landing (padrao do produto: salao)
$lp_seg = (isset($segmento) && $segmento === 'barbearia') ? 'barbearia' : 'salao';
if ($lp_demo) {
    $lp_seg_get = (isset($_GET['segmento']) && in_array($_GET['segmento'], array('barbearia', 'salao'), true))
        ? $_GET['segmento'] : '';
    if ($lp_seg_get !== '') {
        $lp_seg = $lp_seg_get;
        if (!headers_sent()) {
            setcookie('bb_segmento', $lp_seg, time() + 31536000, '/');
        }
        $_COOKIE['bb_segmento'] = $lp_seg;
    } elseif (isset($_COOKIE['bb_segmento']) && in_array($_COOKIE['bb_segmento'], array('barbearia', 'salao'), true)) {
        $lp_seg = $_COOKIE['bb_segmento'];
    } else {
        // Padrao da vitrine: abre no salao. O seletor da hero troca depois.
        $lp_seg = 'salao';
        // Grava o tema para as paginas seguintes (agendamento e site).
        if (!headers_sent()) {
            setcookie('bb_segmento', $lp_seg, time() + 31536000, '/');
        }
        $_COOKIE['bb_segmento'] = $lp_seg;
    }
}

// Troca nome, banner, textos e contatos para a identidade do tema escolhido.
// Sem config_salao, mantem os dados principais e so adapta a apresentacao.
bb_aplicar_segmento($lp_seg);

$lp_nome = isset($nome_sistema) ? (string) $nome_sistema : 'Barbearia PRO';
// Vitrine do SaaS: o nome da pagina e o do produto, nao o do salao de exemplo.
if ($lp_demo) {
    $lp_nome = 'Barbearia PRO — agendamento e gestão para barbearias e salões';
}
// Canonical: sempre a raiz do site, sem parametros e sem /landing.php.
$lp_canonico = rtrim(isset($url_sistema) ? (string) $url_sistema : '', '/') . '/';
$lp_banner = isset($img_banner_index) ? (string) $img_banner_index : '';
$lp_logo = isset($logo_sistema) ? (string) $logo_sistema : '';
$lp_endereco = isset($endereco_sistema) ? (string) $endereco_sistema : '';
$lp_whats = isset($tel_whatsapp) ? (string) $tel_whatsapp : '';
$lp_whats_exibicao = lp_whats_exibicao((isset($whatsapp_sistema) && trim((string) $whatsapp_sistema) !== '') ? $whatsapp_sistema : $lp_whats);
$lp_instagram = isset($instagram_sistema) ? (string) $instagram_sistema : '';
$lp_instagram_exibicao = lp_instagram_exibicao($lp_instagram);
$lp_sobre = isset($texto_sobre) ? trim(strip_tags((string) $texto_sobre)) : '';
$lp_dourado = ($lp_seg === 'salao') ? '#c9a0a6' : '#d9b26a';

// Imagens do tema: um salao nunca herda o banner/foto da barbearia.
if ($lp_seg === 'salao') {
    if (($lp_banner === '' || $lp_banner === 'banner.jpg' || $lp_banner === 'foto_barbearia.jpg')
        && is_file(__DIR__ . '/images/salao-banner.jpg')) {
        $lp_banner = 'salao-banner.jpg';
    }
    if (($lp_logo === '' || $lp_logo === 'logo.png') && is_file(__DIR__ . '/images/logo-salao.png')) {
        $lp_logo = 'logo-salao.png';
    }
}

// Quando o estabelecimento ainda nao trocou o texto padrao do painel,
// a landing usa um texto proprio em vez de mostrar o placeholder.
if ($lp_sobre === '' || stripos($lp_sobre, 'Este texto pode ser alterado no painel') !== false) {
    $lp_sobre = ($lp_seg === 'salao')
        ? 'Cabelo, unhas e estética com profissionais experientes e um atendimento pensado para você.'
        : 'Cortes clássicos e modernos, barba feita no detalhe e um atendimento que respeita o seu tempo.';
}

// Vitrine do SaaS: a descricao fala do produto, nao do salao de exemplo.
if ($lp_demo && stripos($lp_sobre, 'demonstração do Barbearia PRO') !== false) {
    $lp_sobre = 'Barbearia PRO: agendamento online, agenda, financeiro e comissões para barbearias e salões. Grátis até 20 agendamentos/mês; PRO R$ 49/mês ilimitado.';
}

// ---- Dados exibidos na landing ----
$lp_servicos = array();
$lp_profissionais = array();
$lp_depoimentos = array();

try {
    $q = $pdo->prepare("SELECT * FROM servicos WHERE ativo = 'Sim' AND segmento = :seg ORDER BY id ASC LIMIT 6");
    $q->execute(array(':seg' => $lp_seg));
    $lp_servicos = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $lp_servicos = array();
}

try {
    if ($lp_demo) {
        // Na demonstração, prefira a equipe exclusiva do segmento escolhido.
        // Só cai na regra inclusiva (quem atende nos dois temas) se o tema
        // ainda não tiver equipe própria cadastrada.
        $q = $pdo->prepare("SELECT * FROM usuarios WHERE atendimento = 'Sim' AND ativo = 'Sim' AND segmento = :seg ORDER BY id ASC LIMIT 6");
        $q->execute(array(':seg' => $lp_seg));
        $lp_profissionais = $q->fetchAll(PDO::FETCH_ASSOC);
        if (empty($lp_profissionais)) {
            // Sem equipe própria do tema, usa só quem atende nos dois (ou não
            // tem tema definido) — nunca a equipe exclusiva do outro segmento.
            $q = $pdo->query("SELECT * FROM usuarios WHERE atendimento = 'Sim' AND ativo = 'Sim'
                AND (segmento IS NULL OR segmento = '' OR segmento = 'ambos')
                ORDER BY id ASC LIMIT 6");
            $lp_profissionais = $q->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $q = $pdo->query("SELECT * FROM usuarios WHERE atendimento = 'Sim' AND ativo = 'Sim'" . bb_filtro_profissionais() . " ORDER BY id ASC LIMIT 6");
        $lp_profissionais = $q->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $lp_profissionais = array();
}

try {
    // Idem para os depoimentos: na vitrine, só os do tema atual; no site do
    // cliente, aceita também os depoimentos gerais (sem segmento/ambos).
    $sql_dep = "SELECT * FROM comentarios WHERE ativo = 'Sim'";
    if ($lp_demo) {
        $sql_dep .= " AND segmento = :seg";
    } else {
        $sql_dep .= " AND (segmento IS NULL OR segmento = '' OR segmento = 'ambos' OR segmento = :seg)";
    }
    $sql_dep .= " ORDER BY id DESC LIMIT 6";
    $q = $pdo->prepare($sql_dep);
    $q->execute(array(':seg' => $lp_seg));
    $lp_depoimentos = $q->fetchAll(PDO::FETCH_ASSOC);
    if ($lp_demo && empty($lp_depoimentos)) {
        $q = $pdo->query("SELECT * FROM comentarios WHERE ativo = 'Sim'
            AND (segmento IS NULL OR segmento = '' OR segmento = 'ambos')
            ORDER BY id DESC LIMIT 6");
        $lp_depoimentos = $q->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $lp_depoimentos = array();
}

// Foto do profissional: so usa o arquivo se ele existir mesmo.
function lp_prof_foto($foto)
{
    $foto = trim((string) $foto);
    if ($foto === '' || $foto === 'sem-foto.jpg') {
        return '';
    }
    if (!is_file(__DIR__ . '/sistema/painel/img/perfil/' . $foto)) {
        return '';
    }
    return 'sistema/painel/img/perfil/' . implode('/', array_map('rawurlencode', explode('/', $foto)));
}

function lp_iniciais($nome)
{
    $partes = preg_split('/\s+/', trim((string) $nome));
    $ini = mb_strtoupper(mb_substr($partes[0], 0, 1, 'UTF-8'), 'UTF-8');
    if (count($partes) > 1) {
        $ini .= mb_strtoupper(mb_substr(end($partes), 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $ini;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?php echo lp_e($lp_nome); ?></title>
  <meta name="description" content="<?php echo lp_e($lp_sobre); ?>">
  <link rel="canonical" href="<?php echo lp_e($lp_canonico); ?>">
  <?php if ($lp_demo) { ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Barbearia PRO">
  <meta property="og:title" content="Barbearia PRO — agendamento e gestão para barbearias e salões">
  <meta property="og:description" content="<?php echo lp_e($lp_sobre); ?>">
  <meta property="og:url" content="<?php echo lp_e($lp_canonico); ?>">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="Barbearia PRO — agendamento e gestão para barbearias e salões">
  <meta name="twitter:description" content="<?php echo lp_e($lp_sobre); ?>">
  <script type="application/ld+json">{"@context":"https://schema.org","@type":"SoftwareApplication","name":"Barbearia PRO","applicationCategory":"BusinessApplication","operatingSystem":"Web","url":"https://beautypro.site/","offers":[{"@type":"Offer","name":"Grátis","price":"0","priceCurrency":"BRL"},{"@type":"Offer","name":"PRO","price":"49.00","priceCurrency":"BRL"}]}</script>
  <?php } ?>
  <?php if ($lp_logo !== '' && is_file(__DIR__ . '/images/' . $lp_logo)) { ?>
  <link rel="shortcut icon" href="images/<?php echo lp_e($lp_logo); ?>" type="image/x-icon">
  <?php } elseif (isset($icone_site) && $icone_site !== '' && is_file(__DIR__ . '/images/' . $icone_site)) { ?>
  <link rel="shortcut icon" href="images/<?php echo lp_e($icone_site); ?>" type="image/x-icon">
  <?php } ?>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Playfair+Display:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/landing.css">
  <style>:root { --lp-destaque: <?php echo $lp_dourado; ?>; }</style>
</head>
<body data-seg="<?php echo lp_e($lp_seg); ?>">

  <div class="lp-cabeca">
  <?php if ($lp_demo) { ?>
  <div class="lp-faixa-demo" role="note">
    <div class="lp-wrap">
      <span><b>Demonstração</b> — este site é um exemplo do sistema Barbearia PRO — grátis até 20 agendamentos/mês, PRO R$ 49/mês ilimitado: o agendamento e o painel são simulados para <?php echo $lp_seg === 'salao' ? 'salão' : 'barbearia'; ?>.</span>
      <a href="assinar.php">Criar a conta do meu estabelecimento →</a>
    </div>
  </div>
  <?php } ?>
  <header class="lp-topo">
    <div class="lp-wrap">
      <a class="lp-marca" href="landing.php">
        <?php if ($lp_logo !== '' && is_file(__DIR__ . '/images/' . $lp_logo)) { ?>
        <img src="images/<?php echo lp_e($lp_logo); ?>" alt="<?php echo lp_e($lp_nome); ?>">
        <?php } ?>
        <span><?php echo lp_e($lp_nome); ?></span>
      </a>
      <nav class="lp-topo-links">
        <?php if (!empty($lp_servicos)) { ?><a href="#servicos">Serviços</a><?php } ?>
        <?php if ($lp_demo) { ?><a href="#recursos">Recursos</a><?php } ?>
        <a href="#profissionais">Profissionais</a>
        <a href="#contato">Contato</a>
        <a class="lp-btn lp-btn-principal lp-topo-cta" href="index.php?site=1">Entrar no site</a>
      </nav>
    </div>
  </header>
  </div>

  <section class="lp-hero">
    <?php if ($lp_seg !== 'salao') { ?>
    <div class="lp-hero-bg">
      <?php if (is_file(__DIR__ . '/images/' . $lp_banner)) { ?>
      <img src="images/<?php echo lp_e($lp_banner); ?>" alt="">
      <?php } ?>
    </div>
    <?php } ?>
    <div class="lp-wrap">
      <div class="lp-hero-grid">
      <div class="lp-hero-conteudo">
        <span class="lp-kicker"><?php echo $lp_seg === 'salao' ? 'Salão de beleza' : 'Barbearia'; ?> · <?php echo lp_e($lp_nome); ?></span>
        <h1><?php echo $lp_seg === 'salao' ? 'Sua beleza em <span>boas mãos</span>.' : 'Seu estilo, feito com <span>precisão</span>.'; ?></h1>
        <p><?php echo lp_e($lp_sobre); ?> Agende em segundos, escolha seu profissional e chegue sem esperar.</p>

        <?php if ($lp_demo) { ?>
        <div class="lp-hero-segmento" role="group" aria-label="Escolher versão da demonstração">
          <span class="lp-hero-segmento-rotulo">Ver demonstração</span>
          <div class="lp-seg-opcoes">
            <a class="lp-seg<?php echo $lp_seg === 'salao' ? ' ativo' : ''; ?>" href="?segmento=salao&amp;landing=1"<?php echo $lp_seg === 'salao' ? ' aria-current="true"' : ''; ?>>Salão de beleza</a>
            <a class="lp-seg<?php echo $lp_seg === 'barbearia' ? ' ativo' : ''; ?>" href="?segmento=barbearia&amp;landing=1"<?php echo $lp_seg === 'barbearia' ? ' aria-current="true"' : ''; ?>>Barbearia</a>
          </div>
        </div>
        <?php } ?>

        <div class="lp-hero-acoes">
          <a class="lp-btn lp-btn-principal" href="agendamentos">Agendar horário</a>
          <?php if (!empty($lp_servicos)) { ?>
          <a class="lp-btn lp-btn-secundario" href="#servicos">Ver serviços</a>
          <?php } elseif ($lp_demo) { ?>
          <a class="lp-btn lp-btn-secundario" href="#recursos">Ver recursos</a>
          <?php } ?>
        </div>
        <?php if ($lp_demo) { ?>
        <p class="lp-nota-demo">Demonstração: o agendamento e o painel são exemplos do sistema — nenhuma reserva é registrada de verdade.</p>
        <?php } ?>
        <div class="lp-hero-selos">
          <?php if (!empty($lp_servicos)) { ?>
          <span><b><?php echo count($lp_servicos); ?></b> serviços à disposição</span>
          <?php } ?>
          <?php if (!empty($lp_profissionais)) { ?>
          <span><b><?php echo count($lp_profissionais); ?></b> profissionais</span>
          <?php } ?>
          <?php if ($lp_whats !== '') { ?>
          <span>Atendimento por WhatsApp</span>
          <?php } ?>
        </div>
      </div>
      <?php if ($lp_seg === 'salao' && is_file(__DIR__ . '/images/' . $lp_banner)) { ?>
      <figure class="lp-hero-figura">
        <img src="images/<?php echo lp_e($lp_banner); ?>" alt="<?php echo lp_e($lp_nome); ?>">
      </figure>
      <?php } ?>
      </div>
    </div>
  </section>

  <section class="lp-faixa">
    <div class="lp-wrap">
      <div><strong>Agendamento online</strong><small>Escolha serviço, profissional e horário</small></div>
      <div><strong>Profissionais experientes</strong><small>Cuidado e atenção em cada detalhe</small></div>
      <div><strong>Ambiente acolhedor</strong><small>Venha relaxar e sair com autoestima em alta</small></div>
    </div>
  </section>

  <?php if ($lp_demo) { ?>
  <!-- Agendamento e financeiro: os dois pilares do produto na vitrine -->
  <section class="lp-secao" id="agendamento-financeiro">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">Agendamento e financeiro</span>
        <h2>A agenda cheia e o caixa no controle</h2>
        <p>O agendamento alimenta o financeiro. O que o cliente marca vira venda, comissão e conta a receber sem digitação dupla.</p>
      </div>
      <div class="lp-grade">
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">◷</span>
          <h3>Agendamento online</h3>
          <p>O cliente escolhe serviço, profissional, dia e horário sozinho, 24 horas por dia. A agenda de cada profissional se atualiza na hora, sem mensagens e sem conflito de horário.</p>
          <a class="lp-link" href="agendamentos">Ver o agendamento</a>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">◈</span>
          <h3>Controle financeiro</h3>
          <p>Vendas, comissões, contas a pagar e a receber, entradas e saídas em um só lugar. O fechamento do dia mostra o que entrou, o que saiu e o que o profissional recebe.</p>
          <a class="lp-link" href="sistema/">Ver o painel</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Recursos do sistema: apresentacao do produto (nao aparece no site de um cliente) -->
  <section class="lp-secao" id="recursos">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">O sistema por dentro</span>
        <h2>Muito mais que uma página de agendamento</h2>
        <p>Do primeiro clique do cliente ao fechamento do caixa: site, agenda, equipe, financeiro, estoque e fidelidade no mesmo sistema — com um painel completo para o seu estabelecimento.</p>
      </div>
      <div class="lp-grade">
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">◷</span>
          <h3>Agendamento online 24h</h3>
          <p>O cliente escolhe serviço, profissional, dia e horário sozinho. A agenda se organiza sem troca de mensagens e sem espera.</p>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">✦</span>
          <h3>Site próprio com a sua marca</h3>
          <p>Página pública com serviços, equipe, depoimentos, produtos e contato. Nome, logo, banner e textos editáveis no painel.</p>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">▤</span>
          <h3>Painel de gestão completo</h3>
          <p>Agenda por profissional, clientes com histórico, serviços, produtos, cargos e permissões de acesso por módulo.</p>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">◈</span>
          <h3>Financeiro e comissões</h3>
          <p>Contas a pagar e a receber, vendas, entradas e saídas. Comissão calculada por serviço e por profissional.</p>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">☰</span>
          <h3>Estoque e fornecedores</h3>
          <p>Cadastro de produtos, controle de entrada e saída, alerta de estoque baixo e histórico de compras.</p>
        </div>
        <div class="lp-card lp-recurso">
          <span class="lp-recurso-icone">★</span>
          <h3>Fidelidade e retorno</h3>
          <p>Cartão fidelidade, data de retorno e histórico do cliente para trazer de volta quem já confia no seu trabalho.</p>
        </div>
      </div>
    </div>
  </section>
  <?php } ?>

  <?php if (!empty($lp_servicos)) { ?>
  <section class="lp-secao <?php echo $lp_demo ? 'lp-secao-alt' : ''; ?>" id="servicos">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">Serviços</span>
        <h2><?php echo $lp_seg === 'salao' ? 'Beleza de ponta a ponta' : 'Seu visual em boas mãos'; ?></h2>
        <p><?php echo $lp_seg === 'salao' ? 'Cabelo, coloração, unhas e estética com preços claros. Escolha o seu e reserve o horário.' : 'Preços claros e atendimento profissional. Escolha o seu e reserve o horário.'; ?></p>
      </div>
      <div class="lp-grade">
        <?php $s_idx = 0; foreach ($lp_servicos as $s) {
            $s_foto = trim((string) $s['foto']);
            $s_url = '';
            if ($s_foto !== '' && is_file(__DIR__ . '/sistema/painel/img/servicos/' . $s_foto)) {
                $s_url = 'sistema/painel/img/servicos/' . implode('/', array_map('rawurlencode', explode('/', $s_foto)));
            }
            // Vitrine do salão: se a foto ainda for de um serviço masculino,
            // usa uma das fotos do tema salão em vez de mostrar barbearia.
            if ($lp_demo && $lp_seg === 'salao') {
                $s_foto_salao = (strpos($s_foto, 'salao-') === 0);
                $s_parece_barbearia = (!$s_foto_salao && preg_match('/corte|barba|degrade|bigode|masculin|infantil|completo/i', $s_foto));
                if ($s_url === '' || $s_parece_barbearia) {
                    $s_alternativas = array('salao-corte-feminino.jpg', 'salao-coloracao.jpg', 'salao-manicure.jpg');
                    $s_escolhida = $s_alternativas[$s_idx % count($s_alternativas)];
                    if (is_file(__DIR__ . '/sistema/painel/img/servicos/' . $s_escolhida)) {
                        $s_url = 'sistema/painel/img/servicos/' . $s_escolhida;
                    }
                }
            }
            $s_preco = number_format((float) $s['valor'], 2, ',', '.');
            $s_idx++;
        ?>
        <div class="lp-card">
          <div class="lp-card-img">
            <?php if ($s_url !== '') { ?>
            <img src="<?php echo lp_e($s_url); ?>" alt="<?php echo lp_e($s['nome']); ?>" loading="lazy">
            <?php } ?>
          </div>
          <div class="lp-card-corpo">
            <h3><?php echo lp_e($s['nome']); ?></h3>
            <span class="lp-preco">R$ <?php echo $s_preco; ?></span>
            <a class="lp-link" href="agendamentos">Agendar serviço</a>
          </div>
        </div>
        <?php } ?>
      </div>
    </div>
  </section>
  <?php } ?>

  <?php if (!empty($lp_profissionais)) { ?>
  <section class="lp-secao" id="profissionais">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">Equipe</span>
        <h2>Quem vai cuidar de você</h2>
        <p>Nossa equipe está pronta para o seu próximo atendimento.</p>
      </div>
      <div class="lp-grade">
        <?php foreach ($lp_profissionais as $p) {
            $p_url = lp_prof_foto($p['foto']);
        ?>
        <div class="lp-card lp-prof">
          <div class="lp-card-img lp-prof-foto">
            <?php if ($p_url !== '') { ?>
            <img src="<?php echo lp_e($p_url); ?>" alt="<?php echo lp_e($p['nome']); ?>" loading="lazy">
            <?php } else { ?>
            <div class="lp-avatar"><?php echo lp_e(lp_iniciais($p['nome'])); ?></div>
            <?php } ?>
          </div>
          <div class="lp-card-corpo">
            <h3><?php echo lp_e($p['nome']); ?></h3>
            <span class="lp-prof-cargo"><?php echo lp_e($p['nivel']); ?></span>
            <a class="lp-link" href="agendamentos">Agendar com <?php echo lp_e(strtok($p['nome'], ' ')); ?></a>
          </div>
        </div>
        <?php } ?>
      </div>
    </div>
  </section>
  <?php } ?>

  <?php if (!empty($lp_depoimentos)) { ?>
  <section class="lp-secao lp-secao-alt">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">Depoimentos</span>
        <h2>Quem atendemos recomenda</h2>
      </div>
      <div class="lp-grade">
        <?php foreach ($lp_depoimentos as $d) {
            $d_foto = trim((string) $d['foto']);
            $d_url = '';
            if ($d_foto !== '' && $d_foto !== 'sem-foto.jpg' && is_file(__DIR__ . '/sistema/painel/img/comentarios/' . $d_foto)) {
                $d_url = 'sistema/painel/img/comentarios/' . implode('/', array_map('rawurlencode', explode('/', $d_foto)));
            }
        ?>
        <div class="lp-card lp-dep">
          <span class="lp-estrelas">★★★★★</span>
          <p>“<?php echo lp_e($d['texto']); ?>”</p>
          <div class="lp-dep-autor">
            <?php if ($d_url !== '') { ?>
            <img src="<?php echo lp_e($d_url); ?>" alt="<?php echo lp_e($d['nome']); ?>" loading="lazy">
            <?php } else { ?>
            <span class="lp-avatar-mini"><?php echo lp_e(lp_iniciais($d['nome'])); ?></span>
            <?php } ?>
            <strong><?php echo lp_e($d['nome']); ?></strong>
          </div>
        </div>
        <?php } ?>
      </div>
    </div>
  </section>
  <?php } ?>

  <?php if ($lp_demo) { ?>
  <!-- Vantagens: por que o sistema serve para saloes e barbearias -->
  <section class="lp-secao" id="vantagens">
    <div class="lp-wrap">
      <div class="lp-dois">
        <div>
          <span class="lp-kicker">Vantagens</span>
          <h2><?php echo $lp_seg === 'salao' ? 'Feito para o dia a dia do seu salão' : 'Feito para o dia a dia da sua barbearia'; ?></h2>
          <p>Um único sistema para organizar a agenda, a equipe, o caixa e o relacionamento com o cliente. Sem instalar nada e sem planilhas paralelas.</p>
          <ul class="lp-lista-check">
            <li><span class="lp-check">✓</span><span><b>Sem instalação:</b> funciona no navegador do computador, do tablet e do celular.</span></li>
            <li><span class="lp-check">✓</span><span><b>Dois segmentos, uma plataforma:</b> o tema muda para salão ou barbearia sem trocar de sistema.</span></li>
            <li><span class="lp-check">✓</span><span><b>Dados separados:</b> cada estabelecimento tem o próprio banco e a própria credencial.</span></li>
            <li><span class="lp-check">✓</span><span><b>Atualizações contínuas:</b> recursos novos chegam para todos os planos sem reinstalação.</span></li>
            <li><span class="lp-check">✓</span><span><b>Pronto para crescer:</b> do primeiro profissional à equipe completa, com permissões por cargo.</span></li>
          </ul>
        </div>
        <div class="lp-tech">
          <span class="lp-tech-rotulo">Fluxo completo</span>
          <h3>Do celular do cliente ao caixa</h3>
          <p>O caminho inteiro do atendimento acontece dentro do sistema.</p>
          <ol class="lp-passos">
            <li><span><b>Cliente agenda</b><span>Escolhe o serviço, o profissional e o melhor horário no site.</span></span></li>
            <li><span><b>Equipe recebe</b><span>A agenda do dia já aparece organizada no painel.</span></span></li>
            <li><span><b>Atendimento acontece</b><span>Histórico, retorno e fidelidade ficam registrados no cliente.</span></span></li>
            <li><span><b>Caixa fecha</b><span>Venda, comissão e contas a receber entram automaticamente no financeiro.</span></span></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Tecnologia: frontend, backend, isolamento e seguranca -->
  <section class="lp-secao lp-secao-alt" id="tecnologia">
    <div class="lp-wrap">
      <div class="lp-secao-cabecalho">
        <span class="lp-kicker">Tecnologia</span>
        <h2>Construído de ponta a ponta</h2>
        <p>Da interface que o cliente usa até o banco de dados que guarda cada atendimento — com isolamento entre estabelecimentos e foco em segurança.</p>
      </div>
      <div class="lp-tech-grid">
        <div class="lp-tech">
          <span class="lp-tech-rotulo">Frontend</span>
          <h3>A experiência de quem agenda</h3>
          <p>Interface responsiva e leve, pensada para o celular: o cliente conclui o agendamento em poucos toques, sem cadastro complicado.</p>
          <div class="lp-chip-lista">
            <span class="lp-chip">HTML5 e CSS3</span>
            <span class="lp-chip">JavaScript</span>
            <span class="lp-chip">Bootstrap</span>
            <span class="lp-chip">AJAX</span>
            <span class="lp-chip">Tema claro e escuro</span>
          </div>
        </div>
        <div class="lp-tech">
          <span class="lp-tech-rotulo">Backend</span>
          <h3>A operação do estabelecimento</h3>
          <p>Regras de agenda, financeiro, comissões e estoque processadas no servidor, com consultas parametrizadas e relatórios em PDF.</p>
          <div class="lp-chip-lista">
            <span class="lp-chip">PHP</span>
            <span class="lp-chip">MySQL</span>
            <span class="lp-chip">PDO</span>
            <span class="lp-chip">Relatórios PDF</span>
            <span class="lp-chip">Multiusuário</span>
          </div>
        </div>
        <div class="lp-tech">
          <span class="lp-tech-rotulo">Multiestabelecimento</span>
          <h3>Cada loja no seu espaço</h3>
          <p>Cada estabelecimento tem subdomínio próprio, banco de dados separado e uma credencial exclusiva, sem enxergar os dados de outro.</p>
          <div class="lp-chip-lista">
            <span class="lp-chip">Subdomínio próprio</span>
            <span class="lp-chip">Banco isolado</span>
            <span class="lp-chip">Credencial exclusiva</span>
          </div>
        </div>
        <div class="lp-tech">
          <span class="lp-tech-rotulo">Segurança</span>
          <h3>Acesso protegido</h3>
          <p>Senhas com hash forte, proteção contra envio de formulários falsos, limite de tentativas de login e permissões por módulo.</p>
          <div class="lp-chip-lista">
            <span class="lp-chip">Senhas com bcrypt</span>
            <span class="lp-chip">Proteção CSRF</span>
            <span class="lp-chip">Anti brute-force</span>
            <span class="lp-chip">Permissões por cargo</span>
          </div>
        </div>
      </div>
    </div>
  </section>
  <?php } ?>

  <section class="lp-secao <?php echo ($lp_demo ? '' : 'lp-secao-alt'); ?>" id="contato">
    <div class="lp-wrap">
      <div class="lp-contato">
        <div>
          <span class="lp-kicker">Contato</span>
          <h2>Venha nos visitar</h2>
          <p>Prefere falar direto? Chame no WhatsApp ou nos acompanhe no Instagram.</p>
          <a class="lp-btn lp-btn-principal" href="agendamentos">Agendar meu horário</a>
        </div>
        <ul class="lp-lista">
          <?php if ($lp_endereco !== '') { ?>
          <li><span class="lp-icone">⌖</span><div><small>Endereço</small><?php echo lp_e($lp_endereco); ?></div></li>
          <?php } ?>
          <?php if ($lp_whats !== '') { ?>
          <li><span class="lp-icone">☎</span><div><small>WhatsApp</small>
          <?php if ($lp_demo) { ?>
          <a aria-disabled="true" tabindex="-1" title="Contato fictício de demonstração"><?php echo lp_e($lp_whats_exibicao); ?></a>
          <?php } else { ?>
          <a href="http://api.whatsapp.com/send?1=pt_BR&phone=<?php echo lp_e($lp_whats); ?>" target="_blank" rel="noopener"><?php echo lp_e($lp_whats_exibicao); ?></a>
          <?php } ?>
          </div></li>
          <?php } ?>
          <?php if ($lp_instagram !== '') { ?>
          <li><span class="lp-icone">◎</span><div><small>Instagram</small>
          <?php if ($lp_demo) { ?>
          <a aria-disabled="true" tabindex="-1" title="Contato fictício de demonstração"><?php echo lp_e($lp_instagram_exibicao); ?></a>
          <?php } else { ?>
          <a href="<?php echo lp_e($lp_instagram); ?>" target="_blank" rel="noopener"><?php echo lp_e($lp_instagram_exibicao); ?></a>
          <?php } ?>
          </div></li>
          <?php } ?>
          <li><span class="lp-icone">◷</span><div><small>Agendamentos</small>Online, 24 horas por dia</div></li>
        </ul>
      </div>
    </div>
  </section>

  <section class="lp-cta">
    <div class="lp-wrap">
      <h2><?php echo $lp_seg === 'salao' ? 'Seu próximo look começa aqui' : 'Seu próximo corte começa aqui'; ?></h2>
      <p><?php echo $lp_demo ? 'Crie a conta do seu estabelecimento e coloque a agenda no automático. O plano gratuito começa sem cartão.' : 'Reserve em menos de um minuto e garanta o melhor horário do dia.'; ?></p>
      <div class="lp-cta-acoes">
        <a class="lp-btn lp-btn-principal" href="agendamentos">Agendar agora</a>
        <?php if ($lp_demo) { ?>
        <a class="lp-btn lp-btn-secundario" href="assinar.php">Criar minha conta</a>
        <?php } ?>
      </div>
    </div>
  </section>

  <footer class="lp-rodape">
    <div class="lp-wrap">
      <span>&copy; <?php echo date('Y'); ?> <?php echo lp_e($lp_nome); ?>. Todos os direitos reservados.</span>
      <span><a href="index.php?site=1">Entrar no site</a> · <a href="sistema" target="_blank" rel="noopener">Área do estabelecimento</a></span>
    </div>
    <?php if ($lp_demo) { ?>
    <div class="lp-wrap" style="margin-top:14px">
      <span>Demonstração do sistema Barbearia PRO (PRO R$ 49/mês) — feito para salões de beleza, barbearias e qualquer estabelecimento que trabalhe com beleza. <a href="assinar.php">Criar a conta do meu estabelecimento</a></span>
    </div>
    <?php } ?>
  </footer>

  <?php require_once __DIR__ . '/sistema/lead-captura.php'; ?>
  <?php if (bb_lead_render_gate('landing')) { ?>
  <script src="js/lead-captura.js" defer></script>
  <?php } ?>
</body>
</html>
