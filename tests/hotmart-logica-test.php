<?php
// Testes da logica pura do webhook Hotmart (sem banco).
// Rodar: php tests/hotmart-logica-test.php
// Sai com codigo 1 se qualquer caso falhar.

define('BB_HOTMART_SEM_BOOTSTRAP', true);
require_once(__DIR__ . '/../superadmin/_hotmart.php');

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

// --- hottok (timing-safe via hash_equals) ---
conferir('hottok correto', true, hotmart_hottok_valido('segredo', 'segredo'));
conferir('hottok errado', false, hotmart_hottok_valido('segredo', 'outro'));
conferir('hottok vazio nao passa', false, hotmart_hottok_valido('', ''));
conferir('sem hottok configurado nao passa', false, hotmart_hottok_valido('', 'qualquer'));
conferir('hottok recebido vazio nao passa', false, hotmart_hottok_valido('segredo', ''));

// --- mapa de eventos ---
conferir('aprovada ativa', 'ativar', hotmart_acao('PURCHASE_APPROVED'));
conferir('completa ativa', 'ativar', hotmart_acao('PURCHASE_COMPLETE'));
conferir('atrasada', 'atraso', hotmart_acao('PURCHASE_DELAYED'));
conferir('cancelamento assinatura', 'cancelamento', hotmart_acao('SUBSCRIPTION_CANCELLATION'));
conferir('compra cancelada', 'cancelamento', hotmart_acao('PURCHASE_CANCELED'));
conferir('reembolso revoga', 'revogar', hotmart_acao('PURCHASE_REFUNDED'));
conferir('chargeback revoga', 'revogar', hotmart_acao('PURCHASE_CHARGEBACK'));
conferir('boleto impresso ignora', 'ignorar', hotmart_acao('PURCHASE_BILLET_PRINTED'));
conferir('carrinho abandonado ignora', 'ignorar', hotmart_acao('PURCHASE_OUT_OF_SHOPPING_CART'));
conferir('desconhecido ignora', 'ignorar', hotmart_acao('EVENTO_NOVO_DA_HOTMART'));

// --- datas em milissegundos ---
$ms = (int) (strtotime('2026-12-17T12:00:00-03:00') * 1000);
conferir('data ms', '2026-12-17', hotmart_data($ms));
conferir('data segundos', '2026-12-17', hotmart_data((int) ($ms / 1000)));
conferir('data string', '2026-12-17', hotmart_data('2026-12-17'));
conferir('data vazia', '', hotmart_data(''));
conferir('data lixo', '', hotmart_data('abc'));

// --- extracao do payload 2.0.0 ---
$payload = array(
    'id' => 'evt-123',
    'creation_date' => $ms,
    'event' => 'PURCHASE_APPROVED',
    'version' => '2.0.0',
    'data' => array(
        'product' => array('id' => 9301021, 'name' => 'Beauty PRO'),
        'buyer' => array(
            'email' => ' Cliente@Exemplo.com ',
            'name' => 'Maria Silva',
            'checkout_phone' => '+55 (81) 99999-0000',
            'document' => '123.456.789-09',
        ),
        'purchase' => array(
            'transaction' => 'HP123456789',
            'status' => 'APPROVED',
            'approved_date' => $ms,
            'recurrence_number' => 1,
            'price' => array('value' => 54.90, 'currency_value' => 'BRL'),
        ),
        'subscription' => array(
            'status' => 'ACTIVE',
            'subscriber' => array('code' => 'SUB-ABC'),
            'date_next_charge' => (int) (strtotime('2027-01-17T12:00:00-03:00') * 1000),
        ),
    ),
);
$ext = hotmart_extrair($payload);
conferir('extrai produto', 9301021, $ext['produto_id']);
conferir('extrai email normalizado', 'cliente@exemplo.com', $ext['email']);
conferir('extrai telefone digitos', '5581999990000', $ext['telefone']);
conferir('extrai documento digitos', '12345678909', $ext['documento']);
conferir('extrai transacao', 'HP123456789', $ext['transacao']);
conferir('extrai assinante', 'SUB-ABC', $ext['assinante_codigo']);
conferir('extrai proxima cobranca', '2027-01-17', $ext['proxima_cobranca']);
conferir('chave usa id do evento', 'evt-123', hotmart_chave_evento($ext));

$sem_id = $ext;
$sem_id['evento_id'] = '';
conferir('chave sem id e hash estavel', hotmart_chave_evento($sem_id), hotmart_chave_evento($sem_id));
conferir('chave sem id tem 64 chars', 64, strlen(hotmart_chave_evento($sem_id)));

// --- acesso ate ---
conferir('acesso usa proxima cobranca', '2027-01-17', hotmart_acesso_ate($ext, '2026-12-17'));
$sem_proxima = $ext;
$sem_proxima['proxima_cobranca'] = '';
conferir('acesso aprovacao +1 mes', '2027-01-17', hotmart_acesso_ate($sem_proxima, '2026-12-17'));
$absurdo = $ext;
$absurdo['proxima_cobranca'] = '2099-01-01';
conferir('acesso tem teto de 400 dias', date('Y-m-d', strtotime('2026-12-17 +400 days')), hotmart_acesso_ate($absurdo, '2026-12-17'));

// --- graca do atraso ---
conferir('atraso no vencimento: graca', 'graca', hotmart_decisao_atraso('2027-01-17', 5, '2027-01-17'));
conferir('atraso ultimo dia de graca', 'graca', hotmart_decisao_atraso('2027-01-17', 5, '2027-01-22'));
conferir('atraso alem da graca rebaixa', 'rebaixar', hotmart_decisao_atraso('2027-01-17', 5, '2027-01-23'));
conferir('atraso sem vencimento rebaixa', 'rebaixar', hotmart_decisao_atraso('', 5, '2027-01-23'));

// --- slug ---
conferir('slug do nome', 'maria-silva', hotmart_slug_base('Maria Silva', 'maria@exemplo.com'));
conferir('slug com acento', 'salao-beleza-pura', hotmart_slug_base('Salão Beleza Pura', 'x@exemplo.com'));
conferir('slug cai para email', 'joao-barbearia', hotmart_slug_base('', 'joao.barbearia@exemplo.com'));
conferir('slug minimo', 'estabelecimento', hotmart_slug_base('', 'a@b.com'));

echo PHP_EOL . ($total - $falhas) . "/$total casos ok" . PHP_EOL;
exit($falhas > 0 ? 1 : 0);
