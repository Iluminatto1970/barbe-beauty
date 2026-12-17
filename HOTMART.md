# Hotmart — provisionamento automático do Beauty PRO

Produto Hotmart **9301021**, R$ 54,90/mês, afiliado 30% + 10% recorrente
(a comissão é paga pela Hotmart; este código só libera/tira o acesso).
O Asaas continua sendo o caminho direto (R$ 49/mês); os dois convivem no
mesmo estabelecimento sem um derrubar o outro.

## Como funciona

1. **Compra aprovada** (`PURCHASE_APPROVED`/`PURCHASE_COMPLETE`) — procura o
   estabelecimento pelo código do assinante, pela transação e pelo e-mail do
   comprador. Achou: libera o PRO (plano pago, `status=ativo`, vencimento =
   próxima cobrança da Hotmart, nunca retrocede). Não achou: **cria** o
   estabelecimento pelo e-mail/nome da compra (slug e subdomínio gerados,
   banco do cliente provisionado, e-mail de boas-vindas), já ativo no PRO.
   A senha inicial é aleatória: o comprador define a dele em
   `sistema/recuperar-senha.php` com o e-mail da compra.
2. **Atraso** (`PURCHASE_DELAYED`) — marca `atrasada` e mantém o PRO durante
   a graça (`HOTMART_GRACA_DIAS`, padrão 5 dias após o vencimento). Passou
   da graça: cai para o plano grátis (dados e login preservados).
3. **Cancelamento** (`SUBSCRIPTION_CANCELLATION`/`PURCHASE_CANCELED`) —
   mantém o acesso até o fim do ciclo pago; no vencimento cai para o grátis.
4. **Reembolso/chargeback** (`PURCHASE_REFUNDED`/`PURCHASE_CHARGEBACK`) —
   revoga o PRO na hora e cai para o grátis, **exceto** quem também tem
   assinatura Asaas ativa (esse mantém o PRO pelo Asaas).
5. **Data de cobrança atualizada** (`UPDATE_SUBSCRIPTION_CHARGE_DATE`) —
   ajusta o vencimento. Demais eventos são informativos (200, sem efeito).
6. **Outro produto da mesma conta** — ignorado (o hottok é da conta, e a
   conta vende outros produtos). Só o `HOTMART_PRODUTO_ID` provisiona.

As transições por tempo (graça vencida, ciclo cancelado vencido) são
aplicadas por `superadmin/hotmart-reconciliar.php`, para rodar 1x/dia no
cron do servidor:

```
15 3 * * * php /caminho/do/site/superadmin/hotmart-reconciliar.php
```

## Segurança e idempotência

- Header `X-HOTMART-HOTTOK` conferido com `hash_equals` (tempo constante)
  contra a variável de ambiente `HOTMART_HOTTOK`. Sem a variável, o
  endpoint responde 503 e não processa nada; token errado, 401.
- Cada entrega é registrada em `hotmart_eventos` pela chave do evento
  (id da Hotmart ou hash). Reenvio não duplica estabelecimento nem
  pagamento; falha de processamento responde 500 para a Hotmart reenviar,
  e o reenvio retoma o mesmo evento.
- Nenhum payload bruto é gravado (sem PII além de transação/assinante).
- Receita registrada em `saas_pagamentos` com `asaas_payment_id` no formato
  `hotmart:<transação>` (idempotente), status `pago`/`pendente`/`estornado`.

## Banco (aditivo, idempotente)

- Colunas em `tenants`: `hotmart_subscriber_code`, `hotmart_assinatura`
  (`ativa`/`atrasada`/`cancelada`/`suspensa`/`encerrada`/`revogada`),
  `hotmart_transaction`, `hotmart_atualizado_em` (+ índice do assinante).
- Tabela `hotmart_eventos`: chave do evento (única), tipo, transação,
  assinante, tenant, produto, status e detalhe.
- Criação automática em `hotmart_garantir()` (superadmin/_hotmart.php).

## Configuração para entrar no ar

1. No servidor (pool do php-fpm ou arquivo de segredos do Asaas,
   `ASAAS_ENV_FILE`/`.secrets/asaas.env`): definir `HOTMART_HOTTOK` com o
   token da conta Hotmart. Opcionais: `HOTMART_PRODUTO_ID` (padrão
   9301021), `HOTMART_GRACA_DIAS` (padrão 5), `HOTMART_VALOR` (padrão
   54.90, só gera alerta no log se a compra vier com outro valor).
2. Deploy dos arquivos novos (ver abaixo) e cron diário do reconciliador.
3. No painel da Hotmart, no produto 9301021, configurar o webhook
   **2.0.0** para `https://beautypro.site/superadmin/webhook-hotmart.php`
   com os eventos: compra aprovada, compra completa, compra atrasada,
   compra cancelada, reembolso, chargeback, cancelamento de assinatura e
   atualização da data de cobrança.
4. Testar com o evento de teste da Hotmart e conferir `hotmart_eventos`;
   depois uma compra real de teste e o login do comprador (recuperar
   senha pelo e-mail da compra).

## Arquivos

- `superadmin/_hotmart.php` — regras, banco, criação/liberação/rebaixamento.
- `superadmin/webhook-hotmart.php` — endpoint (hottok + envelope HTTP).
- `superadmin/hotmart-reconciliar.php` — cron diário (somente CLI).
- `tests/hotmart-logica-test.php` — lógica pura, sem banco.
- `tests/hotmart-banco-test.php` — integração contra MySQL/MariaDB
  descartável (`HOTMART_TEST_DSN`), recria o schema mínimo do SaaS.
