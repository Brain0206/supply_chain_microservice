import os
from dotenv import load_dotenv

load_dotenv()

BASE_DIR = os.path.dirname(os.path.abspath(__file__))


class Config:
    DB_PATH = os.path.join(BASE_DIR, os.getenv("DB_PATH", "database/distribution.sqlite"))
    PORT = int(os.getenv("PORT", "8084"))
    BIND_HOST = os.getenv("BIND_HOST", "127.0.0.1")
    DEBUG = os.getenv("FLASK_DEBUG", "0") == "1"
