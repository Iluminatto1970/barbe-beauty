<?php
// ============================================================
// CAPTURA DE LEAD NA ENTRADA DO SAAS
// ------------------------------------------------------------
// A landing da instalacao principal exibe este formulario antes
// de liberar a navegacao. O cookie e gravado pela API somente
// depois que o lead foi validado e persistido.
// ============================================================
require_once(__DIR__ . '/leads.php');

if (!function_exists('bb_lead_captura_ativa')) {
    function bb_lead_captura_ativa()
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }
        // Vitrine do SaaS: instalacao principal ou estabelecimento marcado
        // como demo. O site de um cliente real nao transforma o visitante
        // dele em lead da plataforma.
        if (!bb_demo_disponivel()) {
            return false;
        }
        if (!empty($_SESSION['bb_lead_ok']) || !empty($_COOKIE['bb_lead_ok'])) {
            return false;
        }
        return true;
    }
}

if (!function_exists('bb_lead_api_url')) {
    function bb_lead_api_url()
    {
        $base = isset($GLOBALS['url_sistema']) ? rtrim((string) $GLOBALS['url_sistema'], '/') : '';
        return $base . '/lead.php';
    }
}

if (!function_exists('bb_lead_landing_url')) {
    function bb_lead_landing_url()
    {
        $base = isset($GLOBALS['url_sistema']) ? rtrim((string) $GLOBALS['url_sistema'], '/') : '';
        return $base . '/landing.php';
    }
}

if (!function_exists('bb_lead_erro_publico')) {
    function bb_lead_erro_publico()
    {
        if (!isset($_GET['lead_erro']) || $_GET['lead_erro'] === '') {
            return '';
        }
        return 'Não foi possível enviar seu contato. Confira o nome, o WhatsApp/e-mail e o consentimento.';
    }
}

if (!function_exists('bb_lead_render_gate')) {
    /**
     * Imprime o modal e devolve true quando ele foi renderizado, para a
     * pagina incluir o JS apenas nesse caso.
     */
    function bb_lead_render_gate($origem = 'landing')
    {
        if (!bb_lead_captura_ativa()) {
            return false;
        }

        $origem = in_array($origem, array('landing', 'sistema'), true) ? $origem : 'landing';
        $pagina = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        $pagina = bb_lead_pagina_segura($pagina);
        $erro = bb_lead_erro_publico();
        ?>
<div class="bb-lead-overlay" id="bb-lead-gate" role="dialog" aria-modal="true" aria-labelledby="bb-lead-titulo" data-api="<?php echo htmlspecialchars(bb_lead_api_url(), ENT_QUOTES, 'UTF-8'); ?>">
  <div class="bb-lead-painel">
    <div class="bb-lead-marca">Barbearia <strong>PRO</strong></div>
    <h2 id="bb-lead-titulo">Antes de entrar, deixe seu contato</h2>
    <p class="bb-lead-intro">Quer conhecer o sistema? Preencha seu nome e um contato para nossa equipe retornar. Leva menos de um minuto.</p>

    <div class="bb-lead-erro" id="bb-lead-erro" role="alert"<?php echo $erro === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?></div>

    <form id="bb-lead-form" method="post" action="<?php echo htmlspecialchars(bb_lead_api_url(), ENT_QUOTES, 'UTF-8'); ?>" novalidate>
      <input type="hidden" name="origem" value="<?php echo htmlspecialchars($origem, ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="pagina" value="<?php echo htmlspecialchars($pagina, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="bb-lead-campo" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
        <label for="bb-lead-website">Não preencha</label>
        <input type="text" id="bb-lead-website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <div class="bb-lead-campo">
        <label for="bb-lead-nome">Seu nome</label>
        <input type="text" id="bb-lead-nome" name="nome" maxlength="120" autocomplete="name" placeholder="Como podemos te chamar?" required autofocus>
      </div>

      <div class="bb-lead-campo">
        <label for="bb-lead-telefone">WhatsApp <span class="bb-lead-opcional">(ou e-mail)</span></label>
        <input type="tel" id="bb-lead-telefone" name="telefone" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="(00) 00000-0000">
      </div>

      <div class="bb-lead-campo">
        <label for="bb-lead-email">E-mail <span class="bb-lead-opcional">(ou WhatsApp)</span></label>
        <input type="email" id="bb-lead-email" name="email" maxlength="160" autocomplete="email" placeholder="voce@exemplo.com">
      </div>

      <label class="bb-lead-consentimento">
        <input type="checkbox" name="consentimento" value="1" required>
        <span>Concordo em ser contatado pela equipe do Barbearia PRO sobre o sistema. Meus dados serão usados apenas para este retorno.</span>
      </label>

      <button type="submit" class="bb-lead-enviar" id="bb-lead-enviar">Quero conhecer o sistema</button>
      <p class="bb-lead-aviso">Informe pelo menos um contato: WhatsApp ou e-mail.</p>
    </form>

    <div class="bb-lead-sucesso" id="bb-lead-sucesso" hidden>
      <span class="bb-lead-check" aria-hidden="true">✓</span>
      <h3>Contato recebido!</h3>
      <p>Obrigado, <strong id="bb-lead-sucesso-nome">visitante</strong>. Nossa equipe vai usar o contato informado para falar com você.</p>
      <button type="button" class="bb-lead-enviar" id="bb-lead-continuar">Continuar para o site</button>
    </div>
  </div>
</div>
        <?php
        return true;
    }
}
