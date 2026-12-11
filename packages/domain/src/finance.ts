/**
 * Contas a pagar/receber — extraído do legado PHP.
 *
 * `pago` é derivado de `dataPgto` (null = pendente); baixar uma conta já paga
 * é rejeitado para impedir comissão duplicada. O tipo `Serviço` gera a
 * comissão do funcionário somente na baixa, nunca no lançamento pendente.
 */
import { arredondar2, calcularComissao, type Servico, type TipoComissao } from './commission';

export type TipoConta = 'Conta' | 'Serviço' | 'Comissão';

export interface Conta {
  id?: string;
  descricao: string;
  tipo: TipoConta;
  valor: number;
  dataLanc: string;
  dataVenc: string;
  dataPgto: string | null;
  pessoa?: string;
  funcionario?: string;
  servico?: string;
  cliente?: string;
  usuarioLanc?: string;
  usuarioBaixa?: string;
}

export interface DadosConta {
  descricao: string;
  valor: number;
  dataVenc: string;
  dataPgto?: string | null;
}

export class ContaInvalidaError extends Error {
  constructor(mensagem: string) {
    super(mensagem);
    this.name = 'ContaInvalidaError';
  }
}

function validarDados(dados: DadosConta): void {
  if (!dados.descricao || !dados.descricao.trim()) {
    throw new ContaInvalidaError('Insira uma descrição para a conta.');
  }
  if (!Number.isFinite(dados.valor) || dados.valor < 0) {
    throw new ContaInvalidaError(`Valor inválido: ${dados.valor}`);
  }
  if (!dados.dataVenc) {
    throw new ContaInvalidaError('Informe a data de vencimento.');
  }
}

function dataPgtoNormalizada(dataPgto: string | null | undefined): string | null {
  return dataPgto && dataPgto.trim() ? dataPgto : null;
}

/** Cria uma conta a pagar pendente ou já paga (dataPgto informada). */
export function criarConta(
  dados: DadosConta,
  usuarioLanc: string,
  dataLanc: string,
): Conta {
  validarDados(dados);
  const dataPgto = dataPgtoNormalizada(dados.dataPgto);

  return {
    descricao: dados.descricao.trim(),
    tipo: 'Conta',
    valor: arredondar2(dados.valor),
    dataLanc,
    dataVenc: dados.dataVenc,
    dataPgto,
    ...(dataPgto ? { usuarioLanc, usuarioBaixa: usuarioLanc } : { usuarioLanc }),
  };
}

/** Edita os campos informados, preservando lançamento, tipo e autor. */
export function editarConta(original: Conta, alteracoes: Partial<DadosConta>): Conta {
  const dados: DadosConta = {
    descricao: alteracoes.descricao ?? original.descricao,
    valor: alteracoes.valor ?? original.valor,
    dataVenc: alteracoes.dataVenc ?? original.dataVenc,
    dataPgto:
      alteracoes.dataPgto !== undefined ? alteracoes.dataPgto : original.dataPgto,
  };
  validarDados(dados);

  const dataPgto = dataPgtoNormalizada(dados.dataPgto);
  return {
    ...original,
    descricao: dados.descricao.trim(),
    valor: arredondar2(dados.valor),
    dataVenc: dados.dataVenc,
    dataPgto,
    ...(dataPgto ? {} : { usuarioBaixa: undefined }),
  };
}

export function contaPaga(conta: Conta): boolean {
  return conta.dataPgto !== null;
}

/** Baixa uma conta; uma segunda baixa é rejeitada. */
export function baixarConta(conta: Conta, usuarioBaixa: string, dataPgto: string): Conta {
  if (contaPaga(conta)) {
    throw new ContaInvalidaError('Esta conta já foi baixada.');
  }
  return { ...conta, dataPgto, usuarioBaixa };
}

export interface ResultadoBaixaReceber {
  conta: Conta;
  comissao?: Conta;
}

/**
 * Baixa um receber. Se for do tipo Serviço, gera a comissão a pagar do
 * funcionário; contas comuns apenas são baixadas.
 */
export function baixarReceber(
  conta: Conta,
  servico: Servico,
  tipoComissao: TipoComissao,
  usuarioBaixa: string,
  dataPgto: string,
): ResultadoBaixaReceber {
  const baixada = baixarConta(conta, usuarioBaixa, dataPgto);

  if (conta.tipo !== 'Serviço') {
    return { conta: baixada };
  }

  const comissao: Conta = {
    descricao: `Comissão - ${servico.nome}`,
    tipo: 'Comissão',
    valor: calcularComissao(servico, tipoComissao),
    dataLanc: dataPgto,
    dataVenc: dataPgto,
    dataPgto: null,
    funcionario: conta.funcionario,
    servico: conta.servico,
    cliente: conta.pessoa,
    usuarioLanc: usuarioBaixa,
  };

  return { conta: baixada, comissao };
}

export interface ResumoContas {
  totalPago: number;
  totalPendente: number;
  vencidas: Conta[];
  totalVencidas: number;
}

/** Totais de pagos/pendentes e contas vencidas em relação a `hoje`. */
export function resumoContas(contas: Conta[], hoje: string): ResumoContas {
  let totalPago = 0;
  let totalPendente = 0;
  const vencidas: Conta[] = [];

  for (const conta of contas) {
    if (contaPaga(conta)) {
      totalPago += conta.valor;
      continue;
    }
    totalPendente += conta.valor;
    if (conta.dataVenc < hoje) vencidas.push(conta);
  }

  return {
    totalPago: arredondar2(totalPago),
    totalPendente: arredondar2(totalPendente),
    vencidas,
    totalVencidas: arredondar2(vencidas.reduce((total, conta) => total + conta.valor, 0)),
  };
}

/** Saldo projetado: receber pendente menos pagar pendente. */
export function saldo(receber: Conta[], pagar: Conta[]): number {
  const pendente = (contas: Conta[]): number =>
    contas
      .filter((conta) => !contaPaga(conta))
      .reduce((total, conta) => total + conta.valor, 0);

  return arredondar2(pendente(receber) - pendente(pagar));
}
