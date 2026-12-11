import { defineConfig } from '@playwright/test';

const PORTA = 3100;

export default defineConfig({
  testDir: './e2e',
  timeout: 30_000,
  expect: { timeout: 10_000 },
  fullyParallel: false,
  reporter: 'line',
  use: {
    baseURL: `http://127.0.0.1:${PORTA}`,
    trace: 'retain-on-failure',
  },
  webServer: {
    command: `pnpm dev --hostname 127.0.0.1 --port ${PORTA}`,
    // A rota do wizard é a que já falhou por manifesto frio. Exigir 200 nela
    // antes de iniciar os testes impede que o primeiro acesso veja o 404 do
    // servidor de desenvolvimento ainda inicializando.
    url: `http://127.0.0.1:${PORTA}/agendar`,
    reuseExistingServer: false,
    timeout: 180_000,
    env: {
      NEXT_PUBLIC_CLERK_PUBLISHABLE_KEY: '',
      CLERK_SECRET_KEY: '',
    },
  },
});
