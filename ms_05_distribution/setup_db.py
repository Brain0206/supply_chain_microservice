"""Creates the SQLite database and loads sample data. Use --fresh to start over."""
import os
import sys
from contextlib import closing

from config import BASE_DIR, Config
from database import get_db_connection

if "--fresh" in sys.argv and os.path.exists(Config.DB_PATH):
    os.remove(Config.DB_PATH)

is_new = not os.path.exists(Config.DB_PATH)

with closing(get_db_connection()) as conn:
    for name in ["schema.sql"] + (["seed.sql"] if is_new else []):
        with open(os.path.join(BASE_DIR, "database", name), encoding="utf-8") as handle:
            conn.executescript(handle.read())

print(("Created and seeded " if is_new else "Schema checked for ") + Config.DB_PATH)
