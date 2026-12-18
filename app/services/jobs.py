"""Proses 5.0 (notifikasi) dan 6.0 (auto take-down & arsip)."""
from datetime import timedelta

from sqlalchemy.orm import Session

from ..config import REMINDER_LABEL, now, today
from ..database import SessionLocal
from ..models import Berita, Notifikasi, User


def kirim_pengingat(db: Session) -> int:
    """Buat notifikasi H-7/H-3/H-1/hari H untuk berita tayang. Idempotent."""
    hari_ini = today()
    penerima = [uid for (uid,) in db.query(User.user_id).filter(User.role.in_(("user", "viewer")))]
    dibuat = 0
    for selisih, tipe in REMINDER_LABEL.items():
        target = hari_ini + timedelta(days=selisih)
        daftar = db.query(Berita).filter(Berita.status == "tayang", Berita.tanggal_pelaksanaan == target).all()
        for b in daftar:
            sudah = {uid for (uid,) in db.query(Notifikasi.user_id)
                     .filter(Notifikasi.berita_id == b.berita_id, Notifikasi.tipe == tipe)}
            for uid in penerima:
                if uid not in sudah:
                    db.add(Notifikasi(user_id=uid, berita_id=b.berita_id, tipe=tipe))
                    dibuat += 1
    db.commit()
    return dibuat


def arsipkan_kedaluwarsa(db: Session) -> int:
    """Ubah status tayang -> arsip jika tanggal pelaksanaan sudah lewat."""
    daftar = db.query(Berita).filter(Berita.status == "tayang", Berita.tanggal_pelaksanaan < today()).all()
    for b in daftar:
        b.status = "arsip"
        b.archived_at = now()
    db.commit()
    return len(daftar)


def job_arsip():
    with SessionLocal() as db:
        return arsipkan_kedaluwarsa(db)


def job_pengingat():
    with SessionLocal() as db:
        return kirim_pengingat(db)


def jalankan_semua() -> dict:
    return {"diarsipkan": job_arsip(), "notifikasi_dibuat": job_pengingat()}
