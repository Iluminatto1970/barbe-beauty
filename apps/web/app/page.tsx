import type { Metadata } from 'next';
import Link from 'next/link';
import { listarTenantsPublicos } from '../lib/repo';
import { resolverTenant } from '../lib/resolve-tenant';

interface Props {
  searchParams: Promise<{ tenant?: string }>;
}

export const dynamic = 'force-dynamic';

export async function generateMetadata({ searchParams }: Props): Promise<Metadata> {
  const tenant = await resolverTenant(searchParams);
  return {
    title: tenant.nome,
    description: tenant.tagline || tenant.descricao,
  };
}

function preco(valor: number): string {
  return `R$ ${valor.toFixed(2).replace('.', ',')}`;
}

function linkWhatsApp(whatsapp: string, mensagem: string): string {
  const telefone = whatsapp.replace(/\D/g, '');
  return `https://wa.me/${telefone}?text=${encodeURIComponent(mensagem)}`;
}

export default async function HomePage({ searchParams }: Props) {
  const [tenant, tenants] = await Promise.all([
    resolverTenant(searchParams),
    listarTenantsPublicos(),
  ]);

  return (
    <main className="landing">
      <header className="landing-topo">
        <Link className="landing-marca" href={`/?tenant=${tenant.slug}`}>
          {tenant.nome}
        </Link>

        <nav className="landing-tenants" aria-label="Barbearias disponíveis">
          {tenants.map((item) => (
            <Link
              key={item.slug}
              href={`/?tenant=${item.slug}`}
              className={item.slug === tenant.slug ? 'tenant-ativo' : undefined}
            >
              {item.nome}
            </Link>
          ))}
        </nav>
      </header>

      <section className="landing-hero">
        <p className="landing-eyebrow">{tenant.tagline}</p>
        <h1>{tenant.heroTitulo}</h1>
        <p className="landing-hero-texto">{tenant.heroDescricao || tenant.descricao}</p>
        <div className="landing-acoes">
          <a className="botao-dourado" href="#contato">
            Contate-nos
          </a>
          <Link className="botao-contorno" href={`/agendar?tenant=${tenant.slug}`}>
            Agendar horário
          </Link>
        </div>
      </section>

      <section className="landing-secao" aria-labelledby="servicos-titulo">
        <h2 id="servicos-titulo">Nossos Serviços</h2>
        <div className="landing-grid">
          {tenant.servicos.map((servico) => (
            <article className="landing-card" key={servico.nome}>
              <h3>{servico.nome}</h3>
              <p className="landing-preco">{preco(servico.valor)}</p>
            </article>
          ))}
        </div>
      </section>

      <section className="landing-secao" aria-labelledby="produtos-titulo">
        <h2 id="produtos-titulo">Nossos Produtos</h2>
        <div className="landing-grid">
          {tenant.produtos.map((produto) => (
            <article className="landing-card" key={produto.nome}>
              <h3>{produto.nome}</h3>
              <p>{produto.descricao}</p>
              <p className="landing-preco">{preco(produto.valor)}</p>
              <a
                className="landing-link"
                href={linkWhatsApp(
                  tenant.whatsapp,
                  `Olá! Quero comprar o produto ${produto.nome} da ${tenant.nome}.`,
                )}
                target="_blank"
                rel="noreferrer"
              >
                Comprar no WhatsApp
              </a>
            </article>
          ))}
        </div>
      </section>

      <footer className="landing-rodape" id="contato">
        <div>
          <h2>{tenant.nome}</h2>
          <p>{tenant.descricaoRodape || tenant.descricao}</p>
        </div>
        <address>
          {tenant.endereco && <p>{tenant.endereco}</p>}
          {tenant.telefone && <p>{tenant.telefone}</p>}
          {tenant.email && <p>{tenant.email}</p>}
          {tenant.horario && <p>{tenant.horario}</p>}
        </address>
      </footer>
    </main>
  );
}
