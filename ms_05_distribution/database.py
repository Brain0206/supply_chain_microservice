import sqlite3

from config import Config


def get_db_connection():
    conn = sqlite3.connect(Config.DB_PATH, timeout=5)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA foreign_keys = ON")
    return conn
