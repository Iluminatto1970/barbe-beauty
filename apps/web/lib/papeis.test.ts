import { describe, expect, it } from 'vitest';
import { podeAdministrar } from './papeis';

describe('papel de superadmin', () => {
  it('aceita o papel vindo do token de sessão', () => {
    expect(podeAdministrar({ metadata: { role: 'saas_admin' } })).toBe(true);
    expect(podeAdministrar({ orgRole: 'saas_admin' })).toBe(true);
  });

  it('aceita o papel vindo do publicMetadata do usuário (fallback do Backend API)', () => {
    expect(podeAdministrar(null, { role: 'saas_admin' })).toBe(true);
    expect(podeAdministrar({}, { role: ' saas_admin ' })).toBe(true);
  });

  it('nega sessão sem papel, papel de organização e valores vazios', () => {
    expect(podeAdministrar()).toBe(false);
    expect(podeAdministrar(null, null)).toBe(false);
    expect(podeAdministrar({})).toBe(false);
    expect(podeAdministrar({ orgRole: 'org:admin' })).toBe(false);
    expect(podeAdministrar({ metadata: { role: '' } }, { role: 'admin' })).toBe(false);
    expect(podeAdministrar({ metadata: { role: 'barbeiro' } })).toBe(false);
  });
});
