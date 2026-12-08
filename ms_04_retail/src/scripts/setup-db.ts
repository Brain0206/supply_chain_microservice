// Creates the SQLite database and loads sample data. Use --fresh to start over.
import fs from 'fs';
import path from 'path';

async function main(): Promise<void> {
  const root = path.resolve(__dirname, '..');
  const file = path.resolve(root, process.env.DB_PATH || 'database/retail.sqlite');

  if (process.argv.includes('--fresh')) {
    fs.rmSync(file, { force: true });
    fs.rmSync(`${file}-wal`, { force: true });
    fs.rmSync(`${file}-shm`, { force: true });
  }

  const isNew = !fs.existsSync(file);

  const { raw } = await import('../config/db');
  raw.exec(fs.readFileSync(path.join(root, 'database/schema.sqlite.sql'), 'utf8'));

  if (isNew) {
    const row = raw.prepare('SELECT COUNT(*) AS count FROM retails').get() as { count: number };
    if (row.count === 0) {
      raw.exec(fs.readFileSync(path.join(root, 'database/seed.sqlite.sql'), 'utf8'));
    }
  }

  console.log(`${isNew ? 'Created and seeded' : 'Schema checked for'} ${file}`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
