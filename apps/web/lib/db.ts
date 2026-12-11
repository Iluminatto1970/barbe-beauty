/**
 * Cliente SQL do site. Sem `DATABASE_URL`, usa pg-mem (em memória) para que
 * desenvolvimento e testes rodem sem Postgres; em produção usa `pg`.
 */
import { drizzle } from 'drizzle-orm/node-postgres';
import { Pool } from 'pg';
import { newDb } from 'pg-mem';

export const isDevMem = !process.env.DATABASE_URL;

function criarPool(): Pool {
  if (isDevMem) {
    const memoria = newDb();
    const { Pool: PoolMemoria } = memoria.adapters.createPg();
    return new PoolMemoria() as unknown as Pool;
  }

  return new Pool({ connectionString: process.env.DATABASE_URL });
}

export const db = drizzle(criarPool());
