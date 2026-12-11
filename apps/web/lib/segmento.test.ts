import { describe, expect, it } from 'vitest';
import { areasDoSegmento, normalizarSegmento, rotuloSegmento } from './segmento';

describe('segmento do tenant', () => {
  it('reconhece barbearia, salão e os dois', () => {
    expect(normalizarSegmento('barbearia')).toBe('barbearia');
    expect(normalizarSegmento('salao')).toBe('salao');
    expect(normalizarSegmento('Salão')).toBe('salao');
    expect(normalizarSegmento(' BARBEARIA ')).toBe('barbearia');
    expect(normalizarSegmento('ambos')).toBe('ambos');
    expect(normalizarSegmento('barbearia,salao')).toBe('ambos');
  });

  it('cai em "ambos" quando o campo está vazio ou fora do vocabulário', () => {
    expect(normalizarSegmento(undefined)).toBe('ambos');
    expect(normalizarSegmento(null)).toBe('ambos');
    expect(normalizarSegmento('')).toBe('ambos');
    expect(normalizarSegmento('   ')).toBe('ambos');
    expect(normalizarSegmento('estetica')).toBe('ambos');
  });

  it('expande a configuração nas áreas que a landing mostra', () => {
    expect(areasDoSegmento('barbearia')).toEqual(['barbearia']);
    expect(areasDoSegmento('salao')).toEqual(['salao']);
    expect(areasDoSegmento('ambos')).toEqual(['barbearia', 'salao']);
    expect(areasDoSegmento(undefined)).toEqual(['barbearia', 'salao']);
  });

  it('tem rótulo legível para o painel', () => {
    expect(rotuloSegmento('barbearia')).toBe('Barbearia');
    expect(rotuloSegmento('salao')).toBe('Salão');
    expect(rotuloSegmento(null)).toBe('Barbearia e salão');
  });
});
