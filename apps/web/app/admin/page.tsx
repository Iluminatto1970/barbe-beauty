/**
 * Superadmin do SaaS — visão de TODOS os tenants (sem escopo de tenant).
 *
 * ⚠️ Segurança (produção):
 *  - esta rota precisa de auth de `saas_admin` (Clerk org/role) — TODO Fase 1;
 *  - a conexão usa a role `saas_admin` com `BYPASSRLS` (por isso consegue
 *    enxergar os dados de todos os tenants) — ver
 *    `packages/db/sql/03-saas-admin.sql`. No dev (pg-mem) não há RLS.
 */
import type { Metadata } from 'next';
import { auth } from '@clerk/nextjs/server';
import { redirect } from 'next/navigation';
import { clerkAtivo } from '../../lib/clerk';
import { listarResumoAdmin } from '../../lib/repo';
import { OPCOES_SEGMENTO } from '../../lib/segmento';
import { ehSaasAdmin } from '../../lib/saas-admin';
import { salvarSegmento } from './segmento-action';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Admin — Barbearia PRO',
  robots: { index: false, follow: false },
};

/**
 * Guard do superadmin: com o Clerk ativo, exige sessão com o papel
 * `saas_admin`. Sem as chaves (dev), a página abre como antes.
 *
 * O token de sessão padrão não carrega `publicMetadata`, então além dos claims
 * consultamos o usuário no Backend API — é o que faz o painel funcionar com as
 * chaves do `.env.local` sem depender de um template de token customizado.
 */
async function exigirSaasAdmin() {
  if (!clerkAtivo) return;

  const { userId } = await auth();
  if (!userId) redirect('/sign-in?redirect_url=/admin');
  if (!(await ehSaasAdmin())) redirect('/');
}

export default async function AdminPage() {
  await exigirSaasAdmin();
  const tenants = await listarResumoAdmin();
  const totalAgendamentos = tenants.reduce((acc, t) => acc + t.agendamentos, 0);

  return (
    <main style={{ maxWidth: 880, margin: '0 auto', padding: '48px 24px' }}>
      <h1 style={{ fontFamily: 'var(--bp-font-serif)', color: 'var(--bp-texto-forte)' }}>
        Admin do SaaS
      </h1>
      <p style={{ color: 'var(--bp-texto-fraco)' }}>
        Visão superadmin (BYPASSRLS) — {tenants.length} tenant(s), {totalAgendamentos}{' '}
        agendamento(s) no total.
      </p>

      <table
        style={{
          width: '100%',
          borderCollapse: 'collapse',
          marginTop: 24,
          background: 'var(--bp-fundo-card)',
          border: '1px solid var(--bp-borda)',
        }}
      >
        <thead>
          <tr style={{ textAlign: 'left', color: 'var(--bp-texto-fraco)' }}>
            <th style={{ padding: 12 }}>Tenant</th>
            <th style={{ padding: 12 }}>Slug</th>
            <th style={{ padding: 12 }}>Segmento</th>
            <th style={{ padding: 12 }}>Agendamentos</th>
            <th style={{ padding: 12 }}>Serviços</th>
            <th style={{ padding: 12 }}>Usuários</th>
            <th style={{ padding: 12 }}>Comentários</th>
          </tr>
        </thead>
        <tbody>
          {tenants.map((t) => (
            <tr key={t.slug} style={{ borderTop: '1px solid var(--bp-borda)' }}>
              <td style={{ padding: 12 }}>{t.nome}</td>
              <td style={{ padding: 12 }}>
                <a href={`/?tenant=${t.slug}`} style={{ color: 'var(--bp-dourado)' }}>
                  {t.slug}
                </a>
              </td>
              <td style={{ padding: 12 }}>
                <form action={salvarSegmento} style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <input type="hidden" name="slug" value={t.slug} />
                  <select
                    name="segmento"
                    defaultValue={t.segmento}
                    aria-label={`Segmento de ${t.nome}`}
                    style={{
                      background: 'var(--bp-fundo-input)',
                      border: '1px solid var(--bp-borda)',
                      color: 'var(--bp-texto)',
                      padding: '6px 8px',
                    }}
                  >
                    {OPCOES_SEGMENTO.map((opcao) => (
                      <option key={opcao.valor} value={opcao.valor}>
                        {opcao.rotulo}
                      </option>
                    ))}
                  </select>
                  <button
                    type="submit"
                    style={{
                      background: 'var(--bp-dourado)',
                      border: 0,
                      color: 'var(--bp-dourado-escuro)',
                      cursor: 'pointer',
                      fontSize: '0.72rem',
                      letterSpacing: '0.08em',
                      padding: '7px 12px',
                      textTransform: 'uppercase',
                    }}
                  >
                    Salvar
                  </button>
                </form>
              </td>
              <td style={{ padding: 12 }}>{t.agendamentos}</td>
              <td style={{ padding: 12 }}>{t.servicos}</td>
              <td style={{ padding: 12 }}>{t.usuarios}</td>
              <td style={{ padding: 12 }}>{t.comentarios}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </main>
  );
}
