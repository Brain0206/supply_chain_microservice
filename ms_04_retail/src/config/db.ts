import { Database, type SQLQueryBindings } from 'bun:sqlite';
import path from 'path';
import fs from 'fs';

const databaseFile = process.env.DB_PATH ||
  path.join(__dirname, '../../database/retail.sqlite');

fs.mkdirSync(path.dirname(databaseFile), { recursive: true });
const database = new Database(databaseFile, { create: true, strict: true });

function normalizeParams(params: (SQLQueryBindings | Date)[] = []): SQLQueryBindings[] {
  return params.map(param => param instanceof Date ? param.toISOString() : param);
}

class SQLiteAdapter {
  async query<T>(sql: string, params: (SQLQueryBindings | Date)[] = []): Promise<[T, unknown]> {
    const normalizedSql = sql.replace(/\s+FOR\s+UPDATE/gi, '');
    const statement = database.prepare(normalizedSql);
    const normalizedParams = normalizeParams(params);
    const isSelect = /^\s*(SELECT|PRAGMA|WITH)\b/i.test(normalizedSql);

    if (isSelect) {
      const rows = statement.all(...normalizedParams) as T;
      return [rows, undefined];
    }

    const result = statement.run(...normalizedParams);
    return [{ changes: result.changes, lastInsertRowid: result.lastInsertRowid } as T, undefined];
  }

  async getConnection(): Promise<SQLiteAdapter> {
    return this;
  }

  async beginTransaction(): Promise<void> {
    database.exec('BEGIN IMMEDIATE');
  }

  async commit(): Promise<void> {
    database.exec('COMMIT');
  }

  async rollback(): Promise<void> {
    database.exec('ROLLBACK');
  }

  release(): void {}
}

export function initializeDatabase(): void {
  const table = database
    .prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'retails'")
    .get() as { name?: string } | null;

  if (table) return;

  const migrationFile = path.join(__dirname, '../../migrations/0001_init.sql');
  database.exec(fs.readFileSync(migrationFile, 'utf8'));
}

const pool = new SQLiteAdapter();
initializeDatabase();

export default pool;
