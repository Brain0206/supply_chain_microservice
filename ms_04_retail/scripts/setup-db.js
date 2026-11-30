// Creates the SQLite database and loads sample data. Use --fresh to start over.
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');
const file = path.resolve(root, process.env.DB_PATH || 'database/retail.sqlite');
if (process.argv.includes('--fresh')) fs.rmSync(file, { force: true });
const isNew = !fs.existsSync(file);

const { raw } = require('../src/config/db');
raw.exec(fs.readFileSync(path.join(root, 'database/schema.sqlite.sql'), 'utf8'));
if (isNew) raw.exec(fs.readFileSync(path.join(root, 'database/seed.sqlite.sql'), 'utf8'));
console.log(`${isNew ? 'Created and seeded' : 'Schema checked for'} ${file}`);
