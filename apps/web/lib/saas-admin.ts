/**
 * Quem pode administrar o SaaS (visão de todos os tenants com BYPASSRLS).
 *
 * Sem as chaves do Clerk (dev/CI sem `.env.local`), o app roda em modo público
 * e a área abre como antes. Com as chaves, exige sessão de um usuário com o
 * papel `saas_admin`, lido do token de sessão ou — quando o token padrão não
 * carrega o metadado — do `publicMetadata` via Backend API do Clerk.
 */
import { auth, clerkClient } from '@clerk/nextjs/server';
import { clerkAtivo } from './clerk';
import { podeAdministrar, type ClaimsSessao, type MetadadosPublicos } from './papeis';

/** `true` quando a requisição atual pode administrar o SaaS. */
export async function ehSaasAdmin(): Promise<boolean> {
  if (!clerkAtivo) return true;

  const { userId, sessionClaims } = await auth();
  if (!userId) return false;

  const claims = sessionClaims as ClaimsSessao | null;
  if (podeAdministrar(claims)) return true;

  try {
    const client = await clerkClient();
    const usuario = await client.users.getUser(userId);
    return podeAdministrar(claims, usuario.publicMetadata as MetadadosPublicos);
  } catch (erro) {
    console.warn('[saas-admin] não foi possível ler o papel do usuário no Clerk:', erro);
    return false;
  }
}
