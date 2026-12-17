# Aliados — split de 30% (Beauty/Barbearia PRO)

Decisão do Iluminatto (2026-12-14): quem capta o cliente (barbearia/salão)
ganha **30% da venda e 30% de cada recebimento mensal**, via split do Asaas.

## Como funciona

1. **Cadastro do aliado** — público em `/aliado.php` ou pelo painel em
   `superadmin/aliados.php`. Nasce `pendente`.
2. **Aprovação** — só o Iluminatto aprova, no superadmin (menu **Aliados**).
   Sem aprovação, nenhum split é pago.
3. **walletId** — o aliado precisa ter conta no Asaas e informar o
   `walletId` (UUID da carteira dele). Campo pronto no cadastro e no painel;
   pode preencher depois. **Sem walletId válido, split não é enviado.**
4. **Link de captação** — `https://beautypro.site/assinar.php?aliado=CODIGO`
   (também aceita `?ref=` e o campo "Código de indicação" no formulário).
   O cadastro do estabelecimento grava quem captou em
   `tenants.aliado_id` + `tenants.aliado_codigo`. A primeira captação vence:
   link posterior nunca reatribui o cliente.
5. **Split na assinatura** — `asaas_criar_assinatura()` (superadmin/_asaas.php)
   inclui no `POST /v3/subscriptions`:
   ```json
   "split": [{ "walletId": "<uuid do aliado>", "percentualValue": 30.00 }]
   ```
   O split da assinatura é o template das cobranças recorrentes: vale para a
   primeira cobrança (a venda) e para todas as mensalidades seguintes.
   Snapshot local em `tenants.split_percentual` / `split_aplicado_em`.

## Regras importantes

- **30% sobre o líquido, não sobre os R$ 54,90 brutos.** O Asaas calcula
  `percentualValue` sobre o `netValue` (valor depois das taxas do Asaas).
  Em Pix a taxa é baixa; em cartão/boleto o líquido é menor. Comunicar isso
  ao aliado para não gerar expectativa de R$ 14,70 exatos.
- **A venda nunca trava por causa do aliado.** Aliado pendente/rejeitado/
  suspenso, sem walletId ou com walletId inválido ⇒ assinatura criada normal,
  sem split. Se o Asaas recusar o split na criação, a assinatura é recriada
  sem split e o erro vai para o log (`aliados: split recusado...`).
- **Auto-captação não paga**: mesmo e-mail do estabelecimento e do aliado ⇒
  sem split.
- **Cliente captado antes da aprovação** (ou no plano grátis): a captação
  fica gravada; quando a assinatura PRO for criada, o split já entra se o
  aliado estiver aprovado com walletId.
- **Assinatura que já existia** antes da aprovação/walletId: botão
  "Aplicar split nas assinaturas existentes" no painel faz
  `PUT /v3/subscriptions/{id}` com o split. Vale para as **próximas**
  cobranças; cobranças já geradas não mudam (regra do Asaas).
- **Suspender/rejeitar** um aliado não remove o split de assinaturas já
  criadas no Asaas (o template continua lá). Para cortar de verdade, é
  preciso atualizar cada assinatura no Asaas com `split: []` — não
  automatizado de propósito, para não cortar repasse por engano.
- **Webhook**: `PAYMENT_SPLIT_DONE` e eventos `SUBSCRIPTION_SPLIT_*` são
  apenas logados e respondem 200 (o repasse é do Asaas). Sem isso, o evento
  de split marcaria a cobrança paga como pendente de novo.

## Banco (aditivo, idempotente)

- Tabela `saas_aliados`: nome, email (único), telefone, cpf_cnpj, codigo
  (único), wallet_id, percentual (padrão 30.00), status
  (pendente/aprovado/rejeitado/suspenso), aprovado_em.
- Colunas em `tenants`: `aliado_id`, `aliado_codigo`, `split_percentual`,
  `split_aplicado_em` (+ índice `idx_tenant_aliado`).
- Criação automática em `bb_aliados_garantir()` (superadmin/_aliados.php),
  chamada por `asaas_garantir_colunas()`.

## Arquivos

- `superadmin/_aliados.php` — regras, tabela, decisão do split.
- `superadmin/aliados.php` — painel: cadastrar, aprovar/rejeitar/suspender,
  walletId/percentual, aplicar split em assinaturas existentes, link.
- `aliado.php` — cadastro público do aliado (nasce pendente, honeypot+CSRF).
- `assinar.php` / `assinar-salvar.php` — captura `?aliado=`/campo e gravação.
- `superadmin/_asaas.php` — split na criação + fallback + aplicar em existente.
- `superadmin/webhook-asaas.php` — corte dos eventos de split.
- `superadmin/_auth.php` — item "Aliados" no menu (e hardening de cookie de
  sessão que já estava em produção, portado para o repo junto).

## Pendente para o primeiro aliado real

1. Aliado criar conta no Asaas e passar o walletId.
2. Iluminatto aprovar no painel e conferir o walletId.
3. Teste com cobrança real pequena continua pendente no produto como um
   todo (primeiro Pix PRO); o split só se prova de ponta a ponta nesse
   pagamento — conferir `PAYMENT_SPLIT_DONE` no webhook e o repasse na
   conta do aliado.
