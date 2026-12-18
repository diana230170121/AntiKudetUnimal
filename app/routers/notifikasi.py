"""Proses 5.0 - Notifikasi acara terdekat (D4: NOTIFIKASI)."""
from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session, selectinload

from ..database import get_db
from ..deps import get_current_user
from ..models import Notifikasi, User
from ..schemas import NotifikasiOut

router = APIRouter(prefix="/notifikasi", tags=["5.0 Notifikasi"])


@router.get("", response_model=list[NotifikasiOut])
def daftar(belum_dibaca: bool = False, db: Session = Depends(get_db), user: User = Depends(get_current_user)):
    q = db.query(Notifikasi).options(selectinload(Notifikasi.berita)).filter(Notifikasi.user_id == user.user_id)
    if belum_dibaca:
        q = q.filter(Notifikasi.sudah_dibaca.is_(False))
    return q.order_by(Notifikasi.dikirim_pada.desc(), Notifikasi.notif_id.desc()).all()


@router.get("/jumlah-belum-dibaca")
def jumlah(db: Session = Depends(get_db), user: User = Depends(get_current_user)):
    n = db.query(Notifikasi).filter(Notifikasi.user_id == user.user_id, Notifikasi.sudah_dibaca.is_(False)).count()
    return {"belum_dibaca": n}


@router.patch("/{notif_id}/baca", response_model=NotifikasiOut)
def tandai_baca(notif_id: int, db: Session = Depends(get_db), user: User = Depends(get_current_user)):
    n = db.query(Notifikasi).options(selectinload(Notifikasi.berita)).filter(
        Notifikasi.notif_id == notif_id, Notifikasi.user_id == user.user_id).first()
    if not n:
        raise HTTPException(404, "Notifikasi tidak ditemukan")
    n.sudah_dibaca = True
    db.commit()
    return n


@router.post("/baca-semua")
def baca_semua(db: Session = Depends(get_db), user: User = Depends(get_current_user)):
    n = db.query(Notifikasi).filter(Notifikasi.user_id == user.user_id, Notifikasi.sudah_dibaca.is_(False)) \
        .update({Notifikasi.sudah_dibaca: True})
    db.commit()
    return {"diperbarui": n}
