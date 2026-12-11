import type { DiaSemana, EscalaFuncionario } from '@barbearia/domain';
import type { Segmento, SegmentoConfig } from './segmento';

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
  /** Configuração bruta do cadastro: 'barbearia' | 'salao' | 'ambos'. */
  segmento: SegmentoConfig;
  /** Áreas que a landing deve renderizar (derivado de `segmento`). */
  segmentos: Segmento[];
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
