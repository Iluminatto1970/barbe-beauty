/**
 * Proxy (o antigo `middleware` do Next ≤15) — é o que faz `auth()` funcionar
 * nas páginas e server actions.
 *
 * Regras:
 *  - páginas públicas: a landing (inclusive `/?tenant=…`), o wizard de
 *    agendamento, as telas do Clerk e os arquivos estáticos. Nada disso pode
 *    exigir sessão — o site é aberto para quem chega de fora;
 *  - `/admin` (superadmin do SaaS) exige sessão: sem usuário, redireciona para
 *    o sign-in levando o destino de volta. O papel `saas_admin` é conferido na
 *    própria página, com o Backend API do Clerk;
 *  - sem as chaves no ambiente (CI, dev sem `.env.local`), o proxy só deixa a
 *    requisição passar — o app continua no modo público.
 */
import { clerkMiddleware } from '@clerk/nextjs/server';
import { NextResponse, type NextRequest } from 'next/server';

export const clerkAtivo =
  Boolean(process.env.NEXT_PUBLIC_CLERK_PUBLISHABLE_KEY) && Boolean(process.env.CLERK_SECRET_KEY);

/** Rotas que nunca exigem sessão. */
function rotaPublica(req: NextRequest): boolean {
  const { pathname } = req.nextUrl;
  if (pathname === '/') return true;
  return (
    pathname.startsWith('/agendar') ||
    pathname.startsWith('/sign-in') ||
    pathname.startsWith('/sign-up') ||
    pathname.startsWith('/__clerk') ||
    pathname.startsWith('/api/public')
  );
}

/** Área restrita: hoje só o superadmin. */
function rotaProtegida(req: NextRequest): boolean {
  return req.nextUrl.pathname.startsWith('/admin');
}

export default clerkAtivo
  ? clerkMiddleware(async (auth, req) => {
      if (!rotaProtegida(req) || rotaPublica(req)) return;

      const { userId } = await auth();
      if (userId) return;

      const destino = new URL('/sign-in', req.url);
      destino.searchParams.set('redirect_url', req.nextUrl.pathname + req.nextUrl.search);
      return NextResponse.redirect(destino);
    })
  : () => NextResponse.next();

export const config = {
  matcher: [
    // tudo, menos os internos do Next e os arquivos estáticos
    '/((?!_next|[^?]*\\.(?:html?|css|js(?!on)|jpe?g|webp|png|gif|svg|ttf|woff2?|ico|csv|docx?|xlsx?|zip|webmanifest)).*)',
    '/(api|trpc)(.*)',
    '/__clerk/(.*)',
  ],
};
