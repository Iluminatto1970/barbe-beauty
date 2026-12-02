'use server';

/**
 * Campo de segmento no cadastro do tenant (superadmin).
 *
 * A landing pública só mostra as áreas do segmento gravado aqui
 * (`apps/web/lib/segmento.ts`). O valor fora do vocabulário cai em 'ambos'.
 */
import { revalidatePath } from 'next/cache';
import { definirSegmento } from '../../lib/repo';

export async function salvarSegmento(formData: FormData): Promise<void> {
  const slug = String(formData.get('slug') ?? '').trim();
  const segmento = String(formData.get('segmento') ?? '').trim();
  if (!slug) return;

  await definirSegmento(slug, segmento);
  revalidatePath('/admin');
}
