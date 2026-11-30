import type { DiaSemana, EscalaFuncionario } from '@barbearia/domain';

export interface Funcionario {
  id: string;
  nome: string;
  escala: EscalaFuncionario;
}

export interface ServicoPublico {
  nome: string;
  valor: number;
  foto: string;
}

export interface ProdutoPublico {
  nome: string;
  descricao: string;
  valor: number;
  foto: string;
}

export interface Tenant {
  slug: string;
  nome: string;
  tagline: string;
  descricao: string;
  heroTitulo: string;
  heroDescricao: string;
  descricaoRodape: string;
  endereco: string;
  telefone: string;
  whatsapp: string;
  email: string;
  instagram: string;
  horario: string;
  servicos: ServicoPublico[];
  produtos: ProdutoPublico[];
  funcionarios: Funcionario[];
}

export type { DiaSemana, EscalaFuncionario };
