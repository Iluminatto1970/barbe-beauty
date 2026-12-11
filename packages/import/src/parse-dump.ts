/**
 * Parser mínimo dos INSERTs do dump MySQL (phpMyAdmin).
 *
 * Não é um interpretador SQL: lê apenas `INSERT INTO ... (colunas) VALUES
 * (...), (...);`, preservando strings escapadas do MySQL e tipando NULL,
 * inteiros e decimais sem aspas. Linhas com quantidade diferente de colunas
 * são rejeitadas.
 */

export interface TabelaDump {
  nome: string;
  colunas: string[];
  linhas: unknown[][];
}

export class DumpInvalidoError extends Error {
  constructor(mensagem: string) {
    super(mensagem);
    this.name = 'DumpInvalidoError';
  }
}

/** Desescapa as sequências usadas pelo mysqldump dentro de strings. */
export function desescapar(valor: string): string {
  return valor.replace(/\\(.)/gs, (_match, caractere: string) => {
    switch (caractere) {
      case '0':
        return '\0';
      case 'b':
        return '\b';
      case 'n':
        return '\n';
      case 'r':
        return '\r';
      case 't':
        return '\t';
      case 'Z':
        return '\x1a';
      default:
        return caractere;
    }
  });
}

/**
 * Separa os valores de uma tupla por vírgula, respeitando strings com aspas
 * simples/duplas e escapes. Mantém as aspas externas: `parseDump` as remove.
 */
export function splitValues(texto: string): string[] {
  const valores: string[] = [];
  let atual = '';
  let aspas: "'" | '"' | null = null;
  let escapado = false;
  let profundidade = 0;

  for (const caractere of texto) {
    if (escapado) {
      atual += `\\${caractere}`;
      escapado = false;
      continue;
    }

    if (caractere === '\\' && aspas !== null) {
      escapado = true;
      continue;
    }

    if (aspas !== null) {
      atual += caractere;
      if (caractere === aspas) aspas = null;
      continue;
    }

    if (caractere === "'" || caractere === '"') {
      aspas = caractere;
      atual += caractere;
      continue;
    }

    if (caractere === '(') {
      profundidade += 1;
      atual += caractere;
      continue;
    }

    if (caractere === ')') {
      profundidade -= 1;
      atual += caractere;
      continue;
    }

    if (caractere === ',' && profundidade === 0) {
      valores.push(atual.trim());
      atual = '';
      continue;
    }

    atual += caractere;
  }

  if (escapado) atual += '\\';
  if (atual.trim() !== '' || valores.length > 0) valores.push(atual.trim());
  return valores;
}

function converterValor(bruto: string): unknown {
  const valor = bruto.trim();

  if (/^null$/i.test(valor)) return null;

  if (valor.length >= 2 && valor.startsWith("'") && valor.endsWith("'")) {
    return desescapar(valor.slice(1, -1));
  }

  if (valor.length >= 2 && valor.startsWith('"') && valor.endsWith('"')) {
    return desescapar(valor.slice(1, -1));
  }

  if (/^-?\d+$/.test(valor)) return Number(valor);
  if (/^-?(?:\d+\.\d*|\.\d+)(?:e[+-]?\d+)?$/i.test(valor)) return Number(valor);

  return valor;
}

interface LeituraTupla {
  valores: string[];
  fim: number;
}

/** Lê uma tupla `(...)` a partir de `inicio`, inclusive com strings e escapes. */
function lerTupla(sql: string, inicio: number): LeituraTupla {
  let i = inicio;
  while (i < sql.length && /\s/.test(sql[i]!)) i += 1;
  if (sql[i] !== '(') {
    throw new DumpInvalidoError('Valores do INSERT não começam com parêntese.');
  }

  i += 1;
  const valores: string[] = [];
  let atual = '';
  let aspas: "'" | '"' | null = null;
  let escapado = false;
  let profundidade = 0;

  while (i < sql.length) {
    const caractere = sql[i]!;

    if (escapado) {
      atual += `\\${caractere}`;
      escapado = false;
      i += 1;
      continue;
    }

    if (caractere === '\\' && aspas !== null) {
      escapado = true;
      i += 1;
      continue;
    }

    if (aspas !== null) {
      atual += caractere;
      if (caractere === aspas) aspas = null;
      i += 1;
      continue;
    }

    if (caractere === "'" || caractere === '"') {
      aspas = caractere;
      atual += caractere;
      i += 1;
      continue;
    }

    if (caractere === '(') {
      profundidade += 1;
      atual += caractere;
      i += 1;
      continue;
    }

    if (caractere === ')') {
      if (profundidade === 0) {
        valores.push(atual.trim());
        return { valores, fim: i + 1 };
      }
      profundidade -= 1;
      atual += caractere;
      i += 1;
      continue;
    }

    if (caractere === ',' && profundidade === 0) {
      valores.push(atual.trim());
      atual = '';
      i += 1;
      continue;
    }

    atual += caractere;
    i += 1;
  }

  throw new DumpInvalidoError('INSERT sem fechamento de parêntese.');
}

/** Extrai as tabelas e linhas dos INSERTs de um dump. */
export function parseDump(sql: string): TabelaDump[] {
  const tabelas: TabelaDump[] = [];
  const tabelasVistas = new Set<string>();
  const insert = /INSERT\s+INTO\s+`([^`]+)`\s*\(([^)]*)\)\s*VALUES\s*/gi;

  let match: RegExpExecArray | null;
  while ((match = insert.exec(sql)) !== null) {
    const nome = match[1]!;
    const colunas = match[2]!
      .split(',')
      .map((coluna) => coluna.trim().replace(/^`|`$/g, ''))
      .filter(Boolean);

    let i = insert.lastIndex;
    const linhas: unknown[][] = [];

    while (i < sql.length) {
      while (i < sql.length && /\s/.test(sql[i]!)) i += 1;
      if (sql[i] !== '(') break;

      const tupla = lerTupla(sql, i);
      if (tupla.valores.length !== colunas.length) {
        throw new DumpInvalidoError(
          `Tabela ${nome}: esperava ${colunas.length} valores, recebeu ${tupla.valores.length}.`,
        );
      }
      linhas.push(tupla.valores.map(converterValor));
      i = tupla.fim;

      while (i < sql.length && /\s/.test(sql[i]!)) i += 1;
      if (sql[i] === ',') {
        i += 1;
        continue;
      }
      if (sql[i] === ';') {
        i += 1;
      }
      break;
    }

    insert.lastIndex = i;
    // O dump tem um segundo bloco de seeds para o segmento "salao". A
    // importação usa o primeiro bloco canônico de cada tabela, como nos
    // testes de integração do dump real.
    if (linhas.length > 0 && !tabelasVistas.has(nome)) {
      tabelasVistas.add(nome);
      tabelas.push({ nome, colunas, linhas });
    }
  }

  return tabelas;
}
