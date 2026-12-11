'use server';

/**
 * Campo de segmento no cadastro do tenant (superadmin).
 *
 * A landing pública só mostra as áreas do segmento gravado aqui
 * (`apps/web/lib/segmento.ts`). O valor fora do vocabulário cai em 'ambos'.
 *
 * A action é um endpoint público: confere o papel antes de gravar, para que
 * ninguém consiga mudar a configuração de um tenant sem ser superadmin.
 */
import { revalidatePath } from 'next/cache';
import { definirSegmento } from '../../lib/repo';
import { ehSaasAdmin } from '../../lib/saas-admin';

export async function salvarSegmento(formData: FormData): Promise<void> {
  if (!(await ehSaasAdmin())) {
    throw new Error('Apenas o superadmin do SaaS pode alterar o segmento.');
  }

  const slug = String(formData.get('slug') ?? '').trim();
  const segmento = String(formData.get('segmento') ?? '').trim();
  if (!slug) return;

  await definirSegmento(slug, segmento);
  revalidatePath('/admin');
  revalidatePath('/');
}
