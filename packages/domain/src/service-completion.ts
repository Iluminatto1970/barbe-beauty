/**
 * Conclusão de serviço: receber, comissão (só quando pago na hora),
 * fidelidade e data de retorno. Regra canônica de `inserir-servico.php`.
 */
import {
  arredondar2,
  calcularComissao,
  ComissaoInvalidaError,
  type Servico,
  type TipoComissao,
} from './commission';
import type { Conta } from './finance';

export interface ServicoComRetorno extends Servico {
  diasRetorno: number;
}

export interface FinalizarServicoInput {
  servico: ServicoComRetorno;
  tipoComissao: TipoComissao;
  quantidadeCartoes: number;
  cartoesAtuais: number;
  dataAtual: string;
  dataPgto: string;
  valorRecebido: number;
  funcionarioId: string;
  clienteId: string;
  agendamentoId: string;
}

export interface ReceberFinalizado extends Conta {
  pago: boolean;
}

export interface ComissaoFinalizada extends Conta {
  pago: false;
}

export interface ResultadoFinalizacao {
  receber: ReceberFinalizado;
  comissao: ComissaoFinalizada | null;
  cartoes: number;
  dataRetorno: string;
  agendamentoStatus: 'Concluído';
}

/** Soma dias a uma data ISO `YYYY-MM-DD` sem depender do fuso local. */
export function somarDias(data: string, dias: number): string {
  const [ano, mes, dia] = data.split('-').map(Number);
  const base = Date.UTC(ano!, mes! - 1, dia!);
  const resultado = new Date(base + dias * 24 * 60 * 60 * 1000);
  return resultado.toISOString().slice(0, 10);
}

function validarFidelidade(quantidadeCartoes: number, cartoesAtuais: number): void {
  if (!Number.isInteger(quantidadeCartoes) || quantidadeCartoes <= 0) {
    throw new ComissaoInvalidaError(
      `Quantidade de cartões inválida: ${quantidadeCartoes}`,
    );
  }
  if (!Number.isInteger(cartoesAtuais) || cartoesAtuais < 0) {
    throw new ComissaoInvalidaError(`Cartões atuais inválidos: ${cartoesAtuais}`);
  }
}

/** Conclui o atendimento e devolve os lançamentos derivados. */
export function finalizarServico(input: FinalizarServicoInput): ResultadoFinalizacao {
  validarFidelidade(input.quantidadeCartoes, input.cartoesAtuais);

  if (!Number.isFinite(input.valorRecebido) || input.valorRecebido < 0) {
    throw new ComissaoInvalidaError(`Valor recebido inválido: ${input.valorRecebido}`);
  }

  const pago = input.dataPgto <= input.dataAtual;
  const receber: ReceberFinalizado = {
    descricao: input.servico.nome,
    tipo: 'Serviço',
    valor: arredondar2(input.valorRecebido),
    dataLanc: input.dataAtual,
    dataVenc: input.dataPgto,
    dataPgto: pago ? input.dataPgto : null,
    pessoa: input.clienteId,
    funcionario: input.funcionarioId,
    pago,
  };

  const comissao: ComissaoFinalizada | null = pago
    ? {
        descricao: `Comissão - ${input.servico.nome}`,
        tipo: 'Comissão',
        valor: calcularComissao(input.servico, input.tipoComissao),
        dataLanc: input.dataAtual,
        dataVenc: input.dataAtual,
        dataPgto: null,
        cliente: input.clienteId,
        funcionario: input.funcionarioId,
        pago: false,
      }
    : null;

  const cartoes =
    input.cartoesAtuais >= input.quantidadeCartoes ? 0 : input.cartoesAtuais + 1;

  return {
    receber,
    comissao,
    cartoes,
    dataRetorno: somarDias(input.dataAtual, input.servico.diasRetorno),
    agendamentoStatus: 'Concluído',
  };
}
