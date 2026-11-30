// SQLite (node:sqlite, Node 22.13+) behind the subset of the node-postgres
// Pool API that the services use: query(), connect() and transactions.
const path = require("path");
const { DatabaseSync } = require("node:sqlite");
require("dotenv").config({ quiet: true });

const file = path.resolve(__dirname, "..", process.env.DB_PATH || "database/commodity.sqlite");
const sqlite = new DatabaseSync(file);
sqlite.exec("PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON;");
// Timestamps are stored as ISO 8601 UTC so that JavaScript parses them correctly.
sqlite.function("NOW", () => new Date().toISOString());

function bind(value) {
    if (value === undefined) return null;
    if (typeof value === "boolean") return value ? 1 : 0;
    if (Array.isArray(value)) return JSON.stringify(value);
    if (Number.isSafeInteger(value)) return BigInt(value);
    return value;
}

function run(sql, params = []) {
    const values = {};
    // Rows need no explicit lock: transactions are serialized below.
    const text = sql
        .replace(/\s+FOR UPDATE\b/gi, "")
        .replace(/\$(\d+)/g, (_, n) => {
            values[`p${n}`] = bind(params[n - 1]);
            return `:p${n}`;
        });

    try {
        const statement = sqlite.prepare(text);
        const args = Object.keys(values).length ? [values] : [];
        if (statement.columns().length) {
            const rows = statement.all(...args).map(row => ({ ...row }));
            return { rows, rowCount: rows.length };
        }
        return { rows: [], rowCount: Number(statement.run(...args).changes) };
    } catch (error) {
        // Report constraint failures with the PostgreSQL codes the controllers check.
        if (/UNIQUE constraint failed/.test(error.message)) error.code = "23505";
        if (/FOREIGN KEY constraint failed/.test(error.message)) error.code = "23503";
        throw error;
    }
}

// One shared handle, so only one transaction may be open at a time and plain
// queries wait for it to finish.
let idle = Promise.resolve();

async function query(sql, params) {
    await idle;
    return run(sql, params);
}

async function connect() {
    let unlock = null;
    const finish = statement => {
        if (!unlock) return;
        try {
            sqlite.exec(statement);
        } finally {
            unlock();
            unlock = null;
        }
    };

    return {
        async query(sql, params) {
            if (/^\s*BEGIN\b/i.test(sql)) {
                const previous = idle;
                let done;
                idle = new Promise(resolve => { done = resolve; });
                await previous;
                unlock = done;
                sqlite.exec("BEGIN IMMEDIATE");
            } else if (/^\s*(COMMIT|ROLLBACK)\b/i.test(sql)) {
                finish(sql);
            } else {
                return run(sql, params);
            }
            return { rows: [], rowCount: 0 };
        },
        release() {
            finish("ROLLBACK");
        }
    };
}

module.exports = { query, connect, raw: sqlite };
