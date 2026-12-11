import { parseDump } from './parse-dump';
import { mapearImportacao } from './map';
import type { Importacao } from './map';

export { parseDump, splitValues, desescapar, DumpInvalidoError } from './parse-dump';
export type { TabelaDump } from './parse-dump';
export { mapearImportacao } from './map';
export type { Importacao } from './map';

/**
 * Atalho de uma linha: parseia o dump e já mapeia para o tenant.
 * (Em produção, o leitor da fonte vira SELECT no MySQL ao vivo; o mapeamento
 * permanece o mesmo.)
 */
export function importarDump(sql: string, tenantId: string): Importacao {
  return mapearImportacao(tenantId, parseDump(sql));
}
