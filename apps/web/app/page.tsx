import type { Metadata } from 'next';
import Link from 'next/link';
import { listarTenantsPublicos } from '../lib/repo';
import { resolverTenant } from '../lib/resolve-tenant';
import { LandingEffects } from '../components/landing-effects';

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

/** Fotos do ensaio cinematográfico (public/images/cinema), distribuídas pelo catálogo. */
const FOTOS_SERVICO = [
  '/images/cinema/corte.jpg',
  '/images/cinema/salao-corte.jpg',
  '/images/cinema/barba.jpg',
  '/images/cinema/salao-cor.jpg',
  '/images/cinema/detalhe.jpg',
];

const FOTOS_PRODUTO = [
  '/images/cinema/produto-pomada.jpg',
  '/images/cinema/produto-oleo.jpg',
  '/images/cinema/detalhe.jpg',
  '/images/cinema/ambiente.jpg',
];

const GALERIA = [
  {
    src: '/images/cinema/corte.jpg',
    titulo: 'Precisão',
    texto: 'Tesoura, navalha e paciência. Cada corte é desenhado no detalhe.',
  },
  {
    src: '/images/cinema/salao-cor.jpg',
    titulo: 'Coloração',
    texto: 'Mechas, luzes e cor sob medida, com diagnóstico antes de encostar no cabelo.',
  },
  {
    src: '/images/cinema/barba.jpg',
    titulo: 'Ritual',
    texto: 'Toalha quente, navalha afiada e o tempo certo de cada gesto.',
  },
  {
    src: '/images/cinema/salao-ambiente.jpg',
    titulo: 'Ambiente',
    texto: 'Espelho, luz baixa e boa conversa: barbearia e salão no mesmo endereço.',
  },
];

const RITUAL = [
  'Atendimento com hora marcada — sem fila, sem espera.',
  'Consultoria de visagismo para escolher o corte que combina com você.',
  'Finalização com produto premium, do acabamento na navalha à escova modelada.',
];

export default async function HomePage({ searchParams }: Props) {
  const [tenant, tenants] = await Promise.all([
    resolverTenant(searchParams),
    listarTenantsPublicos(),
  ]);

  const agendar = `/agendar?tenant=${tenant.slug}`;

  return (
    <main className="landing">
      <LandingEffects />
      <noscript>
        <style>{'[data-reveal]{opacity:1 !important;transform:none !important}'}</style>
      </noscript>

      <header className="lp-nav">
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

        <Link className="lp-nav-cta" href={agendar}>
          Agendar
        </Link>
      </header>

      {/* ============ HERO — reel em vídeo ============ */}
      <div className="lp-hero">
        <video
          className="lp-hero-video"
          autoPlay
          muted
          loop
          playsInline
          preload="metadata"
          poster="/videos/hero-poster.jpg"
          aria-hidden="true"
          tabIndex={-1}
        >
          <source src="/videos/hero-reel.mp4" type="video/mp4" />
        </video>
        <div className="lp-hero-veu" aria-hidden="true" />
        <div className="lp-hero-conteudo">
          <p className="lp-eyebrow">
            <span className="lp-eyebrow-linha" aria-hidden="true" />
            {tenant.tagline}
          </p>
          <h1>{tenant.heroTitulo}</h1>
          <p className="lp-hero-texto">{tenant.heroDescricao || tenant.descricao}</p>
          <div className="landing-acoes">
            <a className="botao-dourado" href="#contato">
              Contate-nos
            </a>
            <Link className="botao-contorno" href={agendar}>
              Agendar horário
            </Link>
          </div>

          <dl className="lp-stats">
            <div>
              <dt>Profissionais</dt>
              <dd>{String(tenant.funcionarios.length).padStart(2, '0')}</dd>
            </div>
            <div>
              <dt>Serviços no menu</dt>
              <dd>{String(tenant.servicos.length).padStart(2, '0')}</dd>
            </div>
            <div>
              <dt>Funcionamento</dt>
              <dd className="lp-stats-horario">{tenant.horario}</dd>
            </div>
          </dl>
        </div>

        <a className="lp-scroll" href="#servicos" aria-label="Explorar a barbearia">
          <span />
        </a>
      </div>

      {/* ============ FAIXA ============ */}
      <div className="lp-marquee" aria-hidden="true">
        <div className="lp-marquee-trilha">
          {[0, 1].map((volta) => (
            <div className="lp-marquee-bloco" key={volta}>
              {['Corte', 'Barba', 'Coloração', 'Escova', 'Mechas', 'Visagismo', 'Navalha', 'Salão'].map(
                (palavra) => (
                  <span key={palavra}>
                    {palavra}
                    <i>✦</i>
                  </span>
                ),
              )}
            </div>
          ))}
        </div>
      </div>

      {/* ============ EXPERIÊNCIA ============ */}
      <section className="lp-secao lp-exp" aria-labelledby="exp-titulo">
        <div className="lp-exp-midia" data-reveal>
          <figure className="lp-exp-retrato">
            <img
              src="/images/cinema/barbeiro.jpg"
              alt={`Profissional de barbearia da equipe ${tenant.nome}`}
              loading="lazy"
            />
            <figcaption>Barbearia</figcaption>
          </figure>
          <figure className="lp-exp-retrato">
            <img
              src="/images/cinema/salao-profissional.jpg"
              alt={`Profissional de salão da equipe ${tenant.nome}`}
              loading="lazy"
            />
            <figcaption>Salão</figcaption>
          </figure>
        </div>

        <div className="lp-exp-texto">
          <p className="lp-kicker" data-reveal>
            A experiência
          </p>
          <h2 id="exp-titulo" data-reveal style={{ transitionDelay: '80ms' }}>
            Mais que um corte.
            <br />
            Um ritual.
          </h2>
          <p data-reveal style={{ transitionDelay: '160ms' }}>
            {tenant.descricao}
          </p>
          <p data-reveal style={{ transitionDelay: '200ms' }}>
            Do corte e da barba à coloração e à escova: a cadeira é a mesma, o cuidado também.
          </p>
          <ul className="lp-lista">
            {RITUAL.map((item, indice) => (
              <li key={item} data-reveal style={{ transitionDelay: `${220 + indice * 80}ms` }}>
                <span aria-hidden="true">01</span>
                {item}
              </li>
            ))}
          </ul>
        </div>
      </section>

      {/* ============ SERVIÇOS ============ */}
      <section className="lp-secao" id="servicos" aria-labelledby="servicos-titulo">
        <div className="lp-cabecalho" data-reveal>
          <p className="lp-kicker">O menu</p>
          <h2 id="servicos-titulo">Nossos Serviços</h2>
          <p className="lp-sub">
            Do corte e da barba à coloração e à escova: tempo dedicado, produto premium e
            acabamento à altura.
          </p>
        </div>

        <div className="lp-grid">
          {tenant.servicos.map((servico, indice) => (
            <article
              className="lp-card"
              key={servico.nome}
              data-reveal
              style={{ transitionDelay: `${indice * 90}ms` }}
            >
              <div className="lp-card-midia">
                <img
                  src={FOTOS_SERVICO[indice % FOTOS_SERVICO.length]}
                  alt={servico.nome}
                  loading="lazy"
                />
                <span className="lp-card-pill">{preco(servico.valor)}</span>
              </div>
              <div className="lp-card-corpo">
                <h3>{servico.nome}</h3>
                <Link className="lp-card-acao" href={agendar}>
                  Agendar <span aria-hidden="true">→</span>
                </Link>
              </div>
            </article>
          ))}
        </div>
      </section>

      {/* ============ GALERIA ============ */}
      <section className="lp-secao" id="galeria" aria-labelledby="galeria-titulo">
        <div className="lp-cabecalho" data-reveal>
          <p className="lp-kicker">Dentro da casa</p>
          <h2 id="galeria-titulo">O lugar e o gesto</h2>
        </div>

        <div className="lp-galeria">
          {GALERIA.map((foto, indice) => (
            <figure
              className={`lp-galeria-item lp-galeria-item--${indice + 1}`}
              key={foto.src}
              data-reveal
              style={{ transitionDelay: `${indice * 110}ms` }}
            >
              <img src={foto.src} alt={foto.titulo} loading="lazy" />
              <figcaption>
                <strong>{foto.titulo}</strong>
                <span>{foto.texto}</span>
              </figcaption>
            </figure>
          ))}
        </div>
      </section>

      {/* ============ PRODUTOS ============ */}
      <section className="lp-secao" id="produtos" aria-labelledby="produtos-titulo">
        <div className="lp-cabecalho" data-reveal>
          <p className="lp-kicker">Para levar</p>
          <h2 id="produtos-titulo">Nossos Produtos</h2>
          <p className="lp-sub">A mesma finalização de cadeira, agora na sua rotina.</p>
        </div>

        <div className="lp-grid">
          {tenant.produtos.map((produto, indice) => (
            <article
              className="lp-card"
              key={produto.nome}
              data-reveal
              style={{ transitionDelay: `${indice * 90}ms` }}
            >
              <div className="lp-card-midia">
                <img
                  src={FOTOS_PRODUTO[indice % FOTOS_PRODUTO.length]}
                  alt={produto.nome}
                  loading="lazy"
                />
                <span className="lp-card-pill">{preco(produto.valor)}</span>
              </div>
              <div className="lp-card-corpo">
                <h3>{produto.nome}</h3>
                <p className="lp-card-desc">{produto.descricao}</p>
                <a
                  className="lp-card-acao"
                  href={linkWhatsApp(
                    tenant.whatsapp,
                    `Olá! Quero comprar o produto ${produto.nome} da ${tenant.nome}.`,
                  )}
                  target="_blank"
                  rel="noreferrer"
                >
                  Comprar no WhatsApp
                </a>
              </div>
            </article>
          ))}
        </div>
      </section>

      {/* ============ CTA FINAL ============ */}
      <section className="lp-cta" aria-labelledby="cta-titulo">
        <img
          className="lp-cta-fundo"
          src="/images/cinema/ambiente.jpg"
          alt=""
          aria-hidden="true"
          loading="lazy"
        />
        <div className="lp-hero-veu" aria-hidden="true" />
        <div className="lp-cta-conteudo" data-reveal>
          <p className="lp-kicker">Reserve sua cadeira</p>
          <h2 id="cta-titulo">A cadeira está quente.</h2>
          <p>Só falta você. Escolha o horário e a gente cuida do resto.</p>
          <div className="landing-acoes">
            <Link className="botao-dourado" href={agendar}>
              Agendar horário
            </Link>
            <a
              className="botao-contorno"
              href={linkWhatsApp(tenant.whatsapp, `Olá! Quero agendar um horário na ${tenant.nome}.`)}
              target="_blank"
              rel="noreferrer"
            >
              Falar no WhatsApp
            </a>
          </div>
        </div>
      </section>

      {/* ============ RODAPÉ ============ */}
      <footer className="lp-rodape" id="contato">
        <div className="lp-rodape-topo">
          <div className="lp-rodape-marca">
            <Link className="landing-marca" href={`/?tenant=${tenant.slug}`}>
              {tenant.nome}
            </Link>
            <p>{tenant.descricaoRodape || tenant.descricao}</p>
            <div className="lp-rodape-links">
              {tenant.whatsapp && (
                <a href={linkWhatsApp(tenant.whatsapp, 'Olá!')} target="_blank" rel="noreferrer">
                  WhatsApp
                </a>
              )}
              {tenant.instagram && (
                <a
                  href={`https://instagram.com/${tenant.instagram}`}
                  target="_blank"
                  rel="noreferrer"
                >
                  Instagram
                </a>
              )}
              {tenant.email && <a href={`mailto:${tenant.email}`}>E-mail</a>}
            </div>
          </div>

          <address>
            {tenant.endereco && <p>{tenant.endereco}</p>}
            {tenant.telefone && <p>{tenant.telefone}</p>}
            {tenant.email && <p>{tenant.email}</p>}
            {tenant.horario && <p>{tenant.horario}</p>}
          </address>
        </div>

        <div className="lp-rodape-fim">
          <span>
            © {new Date().getFullYear()} {tenant.nome}
          </span>
          <span>Feito para quem leva estilo a sério.</span>
        </div>
      </footer>
    </main>
  );
}
