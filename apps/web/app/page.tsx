import type { Metadata } from 'next';
import Link from 'next/link';
import { listarTenantsPublicos } from '../lib/repo';
import { resolverTenant } from '../lib/resolve-tenant';
import { LandingEffects } from '../components/landing-effects';
import type { Segmento } from '../lib/segmento';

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

/** Fotos neutras do ensaio (public/images/cinema) para os cards do catálogo. */
const FOTOS_SERVICO = [
  '/images/cinema/detalhe.jpg',
  '/images/cinema/ambiente.jpg',
  '/images/cinema/salao-ambiente.jpg',
];

const FOTOS_PRODUTO = [
  '/images/cinema/produto-pomada.jpg',
  '/images/cinema/produto-oleo.jpg',
  '/images/cinema/detalhe.jpg',
];

interface FotoArea {
  src: string;
  titulo: string;
  texto: string;
}

interface Area {
  id: Segmento;
  kicker: string;
  titulo: string;
  texto: string;
  itens: string[];
  capa: string;
  capaAlt: string;
  cta: string;
  fotos: FotoArea[];
}

/**
 * A barbearia e o salão têm áreas próprias, com texto e imagens separados —
 * nada de misturar a cadeira do corte masculino com a do salão.
 */
const AREAS: Area[] = [
  {
    id: 'barbearia',
    kicker: 'Barbearia',
    titulo: 'Tesoura, navalha e tradição.',
    texto:
      'A cadeira de couro, o cheiro de loção e o barbeiro que já sabe o seu corte. Atendimento masculino do começo ao acabamento.',
    itens: [
      'Corte, degradê e acabamento na navalha.',
      'Barba com toalha quente, navalha e óleo calmante.',
      'Pomadas e fixadores para levar para casa.',
    ],
    capa: '/images/cinema/barbeiro.jpg',
    capaAlt: 'Barbeiro da equipe na cadeira da barbearia',
    cta: 'Agendar na barbearia',
    fotos: [
      {
        src: '/images/cinema/corte.jpg',
        titulo: 'Corte',
        texto: 'Tesoura, máquina e paciência: cada corte é desenhado no detalhe.',
      },
      {
        src: '/images/cinema/barba.jpg',
        titulo: 'Barba',
        texto: 'Toalha quente, navalha afiada e o tempo certo de cada gesto.',
      },
      {
        src: '/images/cinema/ambiente.jpg',
        titulo: 'A cadeira',
        texto: 'Couro, madeira e luz baixa: um refúgio no meio da cidade.',
      },
    ],
  },
  {
    id: 'salao',
    kicker: 'Salão',
    titulo: 'Cor, movimento e cuidado.',
    texto:
      'Diagnóstico antes de encostar no cabelo, coloração sob medida e finalização com escova. Para sair com o cabelo do jeito que você imaginou.',
    itens: [
      'Corte feminino e repicado com visagismo.',
      'Coloração, mechas e iluminado sob medida.',
      'Escova, hidratação e finalização para o dia a dia.',
    ],
    capa: '/images/cinema/salao-profissional.jpg',
    capaAlt: 'Profissional do salão com a tesoura na mão',
    cta: 'Agendar no salão',
    fotos: [
      {
        src: '/images/cinema/salao-corte.jpg',
        titulo: 'Corte',
        texto: 'Tesoura e visagismo para valorizar o formato do seu rosto.',
      },
      {
        src: '/images/cinema/salao-cor.jpg',
        titulo: 'Coloração',
        texto: 'Mechas, luzes e cor sob medida, com diagnóstico antes de começar.',
      },
      {
        src: '/images/cinema/salao-escova.jpg',
        titulo: 'Escova',
        texto: 'Secador, escova e produto certo para o cabelo sair com movimento.',
      },
    ],
  },
];

export default async function HomePage({ searchParams }: Props) {
  const [tenant, tenants] = await Promise.all([
    resolverTenant(searchParams),
    listarTenantsPublicos(),
  ]);

  const agendar = `/agendar?tenant=${tenant.slug}`;

  // Cada tenant mostra só as áreas do seu segmento (banco: config.segmento).
  const segmentos = tenant.segmentos;
  const areasVisiveis = AREAS.filter((area) => segmentos.includes(area.id));
  const primeiraArea = areasVisiveis[0]?.id ?? 'servicos';
  const palavras = [
    ...(segmentos.includes('barbearia') ? ['Corte', 'Barba', 'Navalha'] : []),
    ...(segmentos.includes('salao') ? ['Coloração', 'Mechas', 'Escova'] : []),
    'Visagismo',
  ];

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

        <a
          className="lp-scroll"
          href={`#${primeiraArea}`}
          aria-label={
            areasVisiveis.length > 1 ? 'Explorar a barbearia e o salão' : 'Explorar o estabelecimento'
          }
        >
          <span />
        </a>
      </div>

      {/* ============ FAIXA ============ */}
      <div className="lp-marquee" aria-hidden="true">
        <div className="lp-marquee-trilha">
          {[0, 1].map((volta) => (
            <div className="lp-marquee-bloco" key={volta}>
              {palavras.map(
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

      {/* ============ ÁREAS: BARBEARIA E SALÃO ============ */}
      {areasVisiveis.map((area, indiceArea) => (
        <section
          key={area.id}
          id={area.id}
          className={`lp-secao lp-area${indiceArea % 2 === 1 ? ' lp-area--invertida' : ''}`}
          aria-labelledby={`${area.id}-titulo`}
        >
          <div className="lp-area-topo">
            <div className="lp-area-texto">
              <p className="lp-kicker" data-reveal>
                {area.kicker}
              </p>
              <h2 id={`${area.id}-titulo`} data-reveal style={{ transitionDelay: '70ms' }}>
                {area.titulo}
              </h2>
              <p data-reveal style={{ transitionDelay: '130ms' }}>
                {area.texto}
              </p>
              <ul className="lp-lista">
                {area.itens.map((item, indice) => (
                  <li key={item} data-reveal style={{ transitionDelay: `${180 + indice * 70}ms` }}>
                    <span aria-hidden="true">{String(indice + 1).padStart(2, '0')}</span>
                    {item}
                  </li>
                ))}
              </ul>
              <div
                className="landing-acoes lp-area-acoes"
                data-reveal
                style={{ transitionDelay: '380ms' }}
              >
                <Link className="botao-contorno" href={agendar}>
                  {area.cta}
                </Link>
              </div>
            </div>

            <figure className="lp-area-capa" data-reveal style={{ transitionDelay: '120ms' }}>
              <img src={area.capa} alt={area.capaAlt} loading="lazy" />
            </figure>
          </div>

          <div className="lp-area-fotos">
            {area.fotos.map((foto, indice) => (
              <figure key={foto.src} data-reveal style={{ transitionDelay: `${indice * 90}ms` }}>
                <img src={foto.src} alt={foto.titulo} loading="lazy" />
                <figcaption>
                  <strong>{foto.titulo}</strong>
                  <span>{foto.texto}</span>
                </figcaption>
              </figure>
            ))}
          </div>
        </section>
      ))}

      {/* ============ SERVIÇOS ============ */}
      <section className="lp-secao" id="servicos" aria-labelledby="servicos-titulo">
        <div className="lp-cabecalho" data-reveal>
          <p className="lp-kicker">O menu</p>
          <h2 id="servicos-titulo">Nossos Serviços</h2>
          <p className="lp-sub">
            {segmentos.length === 1
              ? segmentos[0] === 'salao'
                ? 'Coloração, corte e escova com tempo dedicado, produto premium e acabamento à altura.'
                : 'Corte, barba e acabamento com tempo dedicado, produto premium e acabamento à altura.'
              : 'Tempo dedicado, produto premium e acabamento à altura — na cadeira da barbearia ou no salão.'}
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
