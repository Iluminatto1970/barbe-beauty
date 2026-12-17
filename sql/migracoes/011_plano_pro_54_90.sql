-- Plano PRO passa de R$ 49,00 para R$ 54,90/mes (decisao do dono,
-- 2026-12-17; mesmo valor da vitrine Hotmart). Vale para novos
-- assinantes: assinaturas ja criadas no Asaas nao sao alteradas.
-- Plano Gratis (valor 0) intacto. A tabela saas_planos existe apenas
-- no banco de controle; nos bancos de estabelecimento o UPDATE e
-- ignorado (DO 0), para a migracao nao falhar.
SET @bb_tem_planos := (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'saas_planos');
SET @bb_sql := IF(@bb_tem_planos > 0, 'UPDATE saas_planos SET valor = 54.90 WHERE nome = ''PRO'' AND valor = 49.00', 'DO 0');
PREPARE bb_stmt FROM @bb_sql;
EXECUTE bb_stmt;
DEALLOCATE PREPARE bb_stmt;
