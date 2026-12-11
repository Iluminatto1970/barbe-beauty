/**
 * Papéis de acesso do painel.
 *
 * O superadmin do SaaS (`/admin`, visão de todos os tenants com BYPASSRLS) é
 * identificado pelo papel `saas_admin`. Ele pode chegar de dois lugares:
 *
 *  - `sessionClaims.metadata.role` / `sessionClaims.orgRole` — se o token de
 *    sessão do Clerk for customizado para expor o metadado;
 *  - `publicMetadata.role` do usuário — lido no Backend API. É o caminho que
 *    funciona sem customizar o token, e por isso a página usa como fallback.
 *
 * A função é pura para poder ser testada sem Clerk.
 */

export const PAPEL_ADMIN = 'saas_admin';

export interface ClaimsSessao {
  orgRole?: string;
  metadata?: { role?: string } | null;
}

export interface MetadadosPublicos {
  role?: string;
}

function limpar(valor: unknown): string | undefined {
  return typeof valor === 'string' && valor.trim() ? valor.trim() : undefined;
}

/**
 * `true` quando alguma das fontes traz o papel de superadmin.
 * Qualquer outra combinação (inclusive sessão sem papel) nega o acesso.
 */
export function podeAdministrar(
  claims?: ClaimsSessao | null,
  publicMetadata?: MetadadosPublicos | null,
): boolean {
  const papeis = [claims?.metadata?.role, claims?.orgRole, publicMetadata?.role].map(limpar);
  return papeis.some((papel) => papel === PAPEL_ADMIN);
}
