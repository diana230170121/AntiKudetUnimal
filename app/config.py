import os
from datetime import datetime, timedelta, timezone, date
from pathlib import Path

from dotenv import load_dotenv

load_dotenv()

BASE_DIR = Path(__file__).resolve().parent.parent

DATABASE_URL = os.getenv("DATABASE_URL", f"sqlite:///{BASE_DIR / 'antikudet.db'}")
SECRET_KEY = os.getenv("SECRET_KEY", "dev-secret-ganti-di-produksi-minimal-32-karakter")
ACCESS_TOKEN_EXPIRE_MINUTES = int(os.getenv("ACCESS_TOKEN_EXPIRE_MINUTES", "1440"))
UPLOAD_DIR = Path(os.getenv("UPLOAD_DIR", str(BASE_DIR / "uploads")))
ENABLE_SCHEDULER = os.getenv("ENABLE_SCHEDULER", "true").lower() == "true"

MAX_UPLOAD_MB = 5
MAX_LAMPIRAN_PER_PENGAJUAN = 5

# Reminder: selisih hari -> label tipe notifikasi (sesuai ERD: H-7/H-3/H-1/hari H)
REMINDER_LABEL = {7: "H-7", 3: "H-3", 1: "H-1", 0: "hari H"}

WIB = timezone(timedelta(hours=7))  # Aceh = WIB


def now() -> datetime:
    """Waktu sekarang (WIB), naive supaya konsisten dengan kolom DateTime."""
    return datetime.now(WIB).replace(tzinfo=None)


def today() -> date:
    return now().date()


def to_naive_wib(dt: datetime) -> datetime:
    if dt.tzinfo is not None:
        return dt.astimezone(WIB).replace(tzinfo=None)
    return dt
