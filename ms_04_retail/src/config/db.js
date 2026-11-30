// SQLite (node:sqlite, Node 22.13+) behind the subset of the mysql2 promise
// pool API that the services use: query(), getConnection() and transactions.
const path = require('path');
const { DatabaseSync } = require('node:sqlite');

const file = path.resolve(__dirname, '../..', process.env.DB_PATH || 'database/retail.sqlite');
const db = new DatabaseSync(file);
db.exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON;');
db.function('GREATEST', (a, b) => Math.max(a, b));

function bind(value) {
  if (value === undefined) return null;
  if (typeof value === 'boolean') return value ? 1 : 0;
  if (value instanceof Date) return value.toISOString().slice(0, 19).replace('T', ' ');
  if (Number.isSafeInteger(value)) return BigInt(value);
  return value;
}

function run(sql, params = []) {
  // Row locks are unnecessary: transactions are serialized below.
  const statement = db.prepare(sql.replace(/\s+FOR UPDATE\b/gi, ''));
  const values = params.map(bind);
  try {
    if (statement.columns().length) return [statement.all(...values)];
    const result = statement.run(...values);
    return [{ affectedRows: Number(result.changes) }];
  } catch (err) {
    if (/UNIQUE constraint failed/.test(err.message)) err.code = 'ER_DUP_ENTRY';
    throw err;
  }
}

// One shared handle, so only one transaction may be open at a time and plain
// queries wait for it to finish.
let idle = Promise.resolve();

async function query(sql, params) {
  await idle;
  return run(sql, params);
}

async function getConnection() {
  let unlock = null;
  const finish = (statement) => {
    if (!unlock) return;
    try {
      db.exec(statement);
    } finally {
      unlock();
      unlock = null;
    }
  };

  return {
    async beginTransaction() {
      const previous = idle;
      let done;
      idle = new Promise((resolve) => { done = resolve; });
      await previous;
      unlock = done;
      db.exec('BEGIN IMMEDIATE');
    },
    async query(sql, params) { return run(sql, params); },
    async commit() { finish('COMMIT'); },
    async rollback() { finish('ROLLBACK'); },
    release() { finish('ROLLBACK'); }
  };
}

module.exports = { query, getConnection, raw: db };
