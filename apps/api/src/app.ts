import Fastify, { type FastifyInstance } from 'fastify';

/** Cria o servidor HTTP da API. Mantido separado do entrypoint para testes. */
export function buildServer(): FastifyInstance {
  const app = Fastify({ logger: false });

  app.get('/health', async () => ({
    status: 'ok',
    servico: 'barbearia-api',
  }));

  return app;
}
