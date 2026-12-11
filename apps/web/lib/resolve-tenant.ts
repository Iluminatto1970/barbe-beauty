import { buscarSiteData, TENANT_PADRAO } from './repo';
import type { Tenant } from './types';

interface SearchParams {
  tenant?: string;
}

/**
 * Resolve o tenant da URL (`?tenant=slug`). Slug desconhecido ou ausente cai
 * no tenant padrão, mantendo a landing sempre renderizável.
 */
export async function resolverTenant(
  searchParams: SearchParams | Promise<SearchParams>,
): Promise<Tenant> {
  const params = await searchParams;
  const slug = params.tenant?.trim() || TENANT_PADRAO;
  const tenant = (await buscarSiteData(slug)) ?? (await buscarSiteData(TENANT_PADRAO));

  if (!tenant) {
    throw new Error(`Tenant padrão não encontrado: ${TENANT_PADRAO}`);
  }

  return tenant;
}
