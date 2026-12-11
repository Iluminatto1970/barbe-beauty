<?php
require_once(__DIR__ . '/_auth.php');
sa_exigir_login();
sa_garantir_tabelas($pdo);

$busca = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$busca = substr($busca, 0, 120);
$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
$resultado = bb_leads_buscar($pdo, $busca, $pagina, 20);
$totalGeral = (int) $pdo->query('SELECT COUNT(*) FROM saas_leads')->fetchColumn();

$rotulosOrigem = array(
    'landing' => 'Landing page',
    'sistema' => 'Acesso ao sistema',
);

sa_topo('Leads');
?>
    <h1>Leads</h1>
    <p class="sub">Contatos deixados por visitantes da landing para retorno comercial.</p>

    <div class="cards">
        <div class="card">
            <div class="rotulo">Total de leads</div>
            <div class="valor"><?php echo $totalGeral; ?></div>
        </div>
        <div class="card">
            <div class="rotulo">Resultado da busca</div>
            <div class="valor"><?php echo $busca !== '' ? (int) $resultado['total'] : '—'; ?></div>
        </div>
    </div>

    <div class="painel">
        <form method="get" action="leads.php" class="acoes-form" style="margin:0 0 16px;flex-wrap:wrap">
            <div class="campo" style="flex:1;min-width:240px;margin:0">
                <label for="q">Buscar por nome, e-mail ou telefone</label>
                <input type="text" id="q" name="q" maxlength="120" value="<?php echo sa_e($busca); ?>" placeholder="Ex.: Maria, maria@exemplo.com ou (11) 99999-9999">
            </div>
            <button type="submit" class="btn primario">Buscar</button>
            <?php if ($busca !== '') { ?>
                <a class="btn" href="leads.php">Limpar</a>
            <?php } ?>
        </form>

        <?php if (count($resultado['itens']) === 0) { ?>
            <p class="muted"><?php echo $busca !== '' ? 'Nenhum lead encontrado para esta busca.' : 'Nenhum lead capturado ainda.'; ?></p>
        <?php } else { ?>
            <table>
                <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Contato</th>
                        <th>Consentimento</th>
                        <th>Origem</th>
                        <th>Recebido em</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($resultado['itens'] as $lead) {
                    $whats = bb_lead_whatsapp_url($lead['telefone']);
                    $origem = isset($rotulosOrigem[$lead['origem']]) ? $rotulosOrigem[$lead['origem']] : $lead['origem'];
                ?>
                    <tr>
                        <td>
                            <strong><?php echo sa_e($lead['nome']); ?></strong>
                            <?php if (!empty($lead['pagina'])) { ?>
                                <br><small class="muted"><?php echo sa_e($lead['pagina']); ?></small>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if (!empty($lead['telefone'])) { ?>
                                <a href="<?php echo sa_e($whats); ?>" target="_blank" rel="noopener"><?php echo sa_e($lead['telefone']); ?></a><br>
                            <?php } ?>
                            <?php if (!empty($lead['email'])) { ?>
                                <a href="mailto:<?php echo sa_e($lead['email']); ?>"><?php echo sa_e($lead['email']); ?></a>
                            <?php } ?>
                            <?php if (empty($lead['telefone']) && empty($lead['email'])) { ?>
                                <span class="muted">—</span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ((int) $lead['consentimento'] === 1) { ?>
                                <span class="badge ok">Sim</span><br>
                                <small class="muted"><?php echo sa_e(bb_lead_data_hora($lead['consentimento_em'])); ?></small>
                            <?php } else { ?>
                                <span class="badge warn">Não</span>
                            <?php } ?>
                        </td>
                        <td><?php echo sa_e($origem); ?></td>
                        <td class="agora"><?php echo sa_e(bb_lead_data_hora($lead['criado_em'])); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>

            <?php if ((int) $resultado['paginas'] > 1) { ?>
                <div class="acoes-form" style="justify-content:space-between;margin-top:16px">
                    <span class="muted">Página <?php echo (int) $resultado['pagina']; ?> de <?php echo (int) $resultado['paginas']; ?> · <?php echo (int) $resultado['total']; ?> lead(s)</span>
                    <span>
                        <?php
                        $parametrosBase = array();
                        if ($busca !== '') {
                            $parametrosBase['q'] = $busca;
                        }
                        if ((int) $resultado['pagina'] > 1) {
                            $parametrosBase['pagina'] = (int) $resultado['pagina'] - 1;
                            echo '<a class="btn pequeno" href="leads.php?' . sa_e(http_build_query($parametrosBase)) . '">Anterior</a> ';
                        }
                        if ((int) $resultado['pagina'] < (int) $resultado['paginas']) {
                            $parametrosBase['pagina'] = (int) $resultado['pagina'] + 1;
                            echo '<a class="btn pequeno" href="leads.php?' . sa_e(http_build_query($parametrosBase)) . '">Próxima</a>';
                        }
                        ?>
                    </span>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
<?php
sa_rodape();
