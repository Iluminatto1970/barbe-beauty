/**
 * Segmento do estabelecimento — decide quais áreas a landing pública mostra.
 *
 * A plataforma atende barbearias, salões e casas que fazem as duas coisas, então
 * o campo é texto livre no banco (`config.segmento`): o painel grava
 * `barbearia`, `salao` ou `ambos`. O parser abaixo aceita variações (acento,
 * caixa, lista com vírgula) e **cai em "ambos" quando o valor está vazio ou não
 * é reconhecido** — um site sem área nenhuma é pior do que um site completo.
 */

export type Segmento = 'barbearia' | 'salao';
export type SegmentoConfig = Segmento | 'ambos';

export const SEGMENTOS: Segmento[] = ['barbearia', 'salao'];

/** Opções do seletor de cadastro/config. */
export const OPCOES_SEGMENTO: { valor: SegmentoConfig; rotulo: string }[] = [
  { valor: 'barbearia', rotulo: 'Barbearia' },
  { valor: 'salao', rotulo: 'Salão' },
  { valor: 'ambos', rotulo: 'Barbearia e salão' },
];

/** Minúsculo, sem acento e sem espaços nas pontas. */
function normalizarTexto(valor: string): string {
  return valor
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim();
}

/** Valor do banco → configuração canônica (nunca vazia). */
export function normalizarSegmento(valor?: string | null): SegmentoConfig {
  const texto = normalizarTexto(valor ?? '');
  if (!texto) return 'ambos';

  if (
    texto === 'ambos' ||
    texto === 'todos' ||
    texto === 'barbearia e salao' ||
    texto === 'barbearia,salao' ||
    texto === 'salao,barbearia'
  ) {
    return 'ambos';
  }
  if (texto === 'barbearia' || texto === 'barbeiro' || texto === 'barbershop') return 'barbearia';
  if (texto === 'salao' || texto === 'salao de beleza' || texto === 'beleza') return 'salao';

  return 'ambos';
}

/** Áreas que a landing deve renderizar. */
export function areasDoSegmento(valor?: string | null): Segmento[] {
  const config = normalizarSegmento(valor);
  return config === 'ambos' ? [...SEGMENTOS] : [config];
}

/** Rótulo legível (admin, títulos). */
export function rotuloSegmento(valor?: string | null): string {
  const config = normalizarSegmento(valor);
  if (config === 'ambos') return 'Barbearia e salão';
  return config === 'salao' ? 'Salão' : 'Barbearia';
}
