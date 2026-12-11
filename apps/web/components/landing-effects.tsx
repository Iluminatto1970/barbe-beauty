'use client';

import { useEffect } from 'react';

/**
 * Efeitos da landing cinematográfica:
 *  - revela blocos `[data-reveal]` quando entram na viewport (IntersectionObserver);
 *  - publica `--lp-scroll` (0..1) no `<html>` para parallax/zoom suave no hero;
 *  - marca a navbar como compacta depois do primeiro scroll.
 *
 * Tudo degrada bem: sem JS os blocos ficam visíveis (ver `<noscript>` na página),
 * sem IntersectionObserver o conteúdo é revelado de imediato e com
 * `prefers-reduced-motion` nenhum movimento é aplicado.
 */
export function LandingEffects() {
  useEffect(() => {
    const reduzir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const alvos = Array.from(document.querySelectorAll<HTMLElement>('[data-reveal]'));

    if (reduzir || typeof IntersectionObserver === 'undefined') {
      for (const alvo of alvos) alvo.classList.add('is-visivel');
      return;
    }

    const observador = new IntersectionObserver(
      (entradas) => {
        for (const entrada of entradas) {
          if (!entrada.isIntersecting) continue;
          entrada.target.classList.add('is-visivel');
          observador.unobserve(entrada.target);
        }
      },
      { rootMargin: '0px 0px -10% 0px', threshold: 0.1 },
    );

    for (const alvo of alvos) observador.observe(alvo);

    const raiz = document.documentElement;
    let pedido = 0;

    const aoRolar = () => {
      if (pedido) return;
      pedido = window.requestAnimationFrame(() => {
        pedido = 0;
        const y = window.scrollY || 0;
        const altura = window.innerHeight || 1;
        raiz.style.setProperty('--lp-scroll', String(Math.min(y / altura, 1.4)));
        document.body.classList.toggle('lp-rolou', y > 24);
      });
    };

    aoRolar();
    window.addEventListener('scroll', aoRolar, { passive: true });

    return () => {
      observador.disconnect();
      window.removeEventListener('scroll', aoRolar);
      if (pedido) window.cancelAnimationFrame(pedido);
      document.body.classList.remove('lp-rolou');
    };
  }, []);

  return null;
}
