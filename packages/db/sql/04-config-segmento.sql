-- Segmento do estabelecimento na configuração do site.
--
-- A landing pública mostra apenas as áreas do segmento do tenant
-- (`apps/web/lib/segmento.ts`): 'barbearia', 'salao' ou 'ambos'.
-- O valor vazio é tratado como 'ambos' pela aplicação — por isso o DEFAULT
-- já nasce com o caso mais permissivo.
--
-- Aplicar no Postgres do site ANTES de publicar o app com a coluna no schema
-- (`packages/db/src/schema.ts`, tabela `config`).

ALTER TABLE config
  ADD COLUMN IF NOT EXISTS segmento text NOT NULL DEFAULT 'ambos';

-- Estabelecimentos que já existem e são barbearias (o importador legado só
-- trouxe o catálogo da barbearia). Ajuste os slugs conforme a base real.
UPDATE config
   SET segmento = 'barbearia'
 WHERE segmento = 'ambos';
