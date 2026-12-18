"""Proses 2.0 - Pengajuan acara oleh User Ormawa (D2: PENGAJUAN_ACARA + LAMPIRAN)."""
from typing import Optional

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session, selectinload

from ..config import MAX_LAMPIRAN_PER_PENGAJUAN, now
from ..database import get_db
from ..deps import get_current_user, require_roles
from ..models import Lampiran, PengajuanAcara, User
from ..schemas import LampiranOut, PengajuanCreate, PengajuanOut, PengajuanUpdate
from ..services.files import hapus_file, simpan_gambar

router = APIRouter(prefix="/pengajuan", tags=["2.0 Pengajuan Acara"])

_LOAD = (selectinload(PengajuanAcara.ormawa), selectinload(PengajuanAcara.lampiran),
         selectinload(PengajuanAcara.berita))


def ambil_pengajuan(db: Session, pid: int) -> PengajuanAcara:
    p = db.query(PengajuanAcara).options(*_LOAD).filter(PengajuanAcara.pengajuan_id == pid).first()
    if not p:
        raise HTTPException(404, "Pengajuan tidak ditemukan")
    return p


def _milik_sendiri(p: PengajuanAcara, user: User):
    if user.role != "admin" and p.user_id != user.user_id:
        raise HTTPException(403, "Bukan pengajuan milik Anda")


def _hanya_diproses(p: PengajuanAcara):
    if p.status != "diproses":
        raise HTTPException(409, f"Pengajuan sudah {p.status}, tidak bisa diubah")


@router.post("", response_model=PengajuanOut, status_code=201, summary="Ajukan acara baru")
def buat_pengajuan(body: PengajuanCreate, db: Session = Depends(get_db),
                   user: User = Depends(require_roles("user"))):
    if not user.ormawa_id:
        raise HTTPException(409, "Akun Anda belum terhubung ke ormawa, hubungi admin")
    if body.waktu_pelaksanaan <= now():
        raise HTTPException(422, "waktu_pelaksanaan harus di masa depan")
    p = PengajuanAcara(user_id=user.user_id, ormawa_id=user.ormawa_id, status="diproses", **body.model_dump())
    db.add(p)
    db.commit()
    return ambil_pengajuan(db, p.pengajuan_id)


@router.get("", response_model=list[PengajuanOut],
            summary="User: pengajuan milik sendiri. Admin: semua (antrian), filter status")
def daftar_pengajuan(status: Optional[str] = None, db: Session = Depends(get_db),
                     user: User = Depends(require_roles("user", "admin"))):
    q = db.query(PengajuanAcara).options(*_LOAD)
    if user.role == "user":
        q = q.filter(PengajuanAcara.user_id == user.user_id)
    if status:
        q = q.filter(PengajuanAcara.status == status)
    # antrian: yang paling lama menunggu di atas
    return q.order_by(PengajuanAcara.diajukan_pada.asc() if status == "diproses"
                      else PengajuanAcara.diajukan_pada.desc()).all()


@router.get("/{pengajuan_id}", response_model=PengajuanOut)
def detail_pengajuan(pengajuan_id: int, db: Session = Depends(get_db),
                     user: User = Depends(require_roles("user", "admin"))):
    p = ambil_pengajuan(db, pengajuan_id)
    _milik_sendiri(p, user)
    return p


@router.put("/{pengajuan_id}", response_model=PengajuanOut, summary="Ubah pengajuan (selama masih diproses)")
def ubah_pengajuan(pengajuan_id: int, body: PengajuanUpdate, db: Session = Depends(get_db),
                   user: User = Depends(require_roles("user"))):
    p = ambil_pengajuan(db, pengajuan_id)
    _milik_sendiri(p, user)
    _hanya_diproses(p)
    data = body.model_dump(exclude_unset=True)
    if data.get("waktu_pelaksanaan") and data["waktu_pelaksanaan"] <= now():
        raise HTTPException(422, "waktu_pelaksanaan harus di masa depan")
    for k, v in data.items():
        setattr(p, k, v)
    db.commit()
    return ambil_pengajuan(db, pengajuan_id)


@router.delete("/{pengajuan_id}", status_code=204, summary="Batalkan pengajuan (selama masih diproses)")
def hapus_pengajuan(pengajuan_id: int, db: Session = Depends(get_db),
                    user: User = Depends(require_roles("user"))):
    p = ambil_pengajuan(db, pengajuan_id)
    _milik_sendiri(p, user)
    _hanya_diproses(p)
    for l in p.lampiran:
        hapus_file(l.file_path)
    db.delete(p)
    db.commit()


@router.post("/{pengajuan_id}/lampiran", response_model=LampiranOut, status_code=201,
             summary="Upload poster/gambar (png/jpg/webp, maks 5 MB)")
async def upload_lampiran(pengajuan_id: int, tipe_file: str = Form("poster"), file: UploadFile = File(...),
                          db: Session = Depends(get_db), user: User = Depends(require_roles("user"))):
    if tipe_file not in ("poster", "gambar"):
        raise HTTPException(422, "tipe_file harus poster atau gambar")
    p = ambil_pengajuan(db, pengajuan_id)
    _milik_sendiri(p, user)
    _hanya_diproses(p)
    if len(p.lampiran) >= MAX_LAMPIRAN_PER_PENGAJUAN:
        raise HTTPException(409, f"Maksimal {MAX_LAMPIRAN_PER_PENGAJUAN} lampiran")
    nama = await simpan_gambar(file)
    l = Lampiran(pengajuan_id=pengajuan_id, file_path=nama, tipe_file=tipe_file)
    db.add(l)
    db.commit()
    return l


@router.delete("/{pengajuan_id}/lampiran/{lampiran_id}", status_code=204)
def hapus_lampiran(pengajuan_id: int, lampiran_id: int, db: Session = Depends(get_db),
                   user: User = Depends(require_roles("user"))):
    p = ambil_pengajuan(db, pengajuan_id)
    _milik_sendiri(p, user)
    _hanya_diproses(p)
    l = next((x for x in p.lampiran if x.lampiran_id == lampiran_id), None)
    if not l:
        raise HTTPException(404, "Lampiran tidak ditemukan")
    hapus_file(l.file_path)
    db.delete(l)
    db.commit()
