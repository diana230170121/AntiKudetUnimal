"""Proses 3.0 - Review & publikasi berita (D2, D3) + statistik + trigger job manual."""
from typing import Optional

from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy import func
from sqlalchemy.orm import Session, selectinload

from ..config import now, today
from ..database import get_db
from ..deps import require_roles
from ..models import Berita, PengajuanAcara, User
from ..schemas import (BeritaCreate, BeritaOut, BeritaUpdate, PengajuanOut,
                       PengajuanUpdate, SetujuiIn, TolakIn)
from ..services import jobs
from .pengajuan import _hanya_diproses, ambil_pengajuan

router = APIRouter(prefix="/admin", tags=["3.0 Review & Publikasi (Admin)"])
admin_only = require_roles("admin")

_LOAD_BERITA = (selectinload(Berita.pengajuan).selectinload(PengajuanAcara.ormawa),
                selectinload(Berita.pengajuan).selectinload(PengajuanAcara.lampiran))


def _berita_or_404(db: Session, bid: int) -> Berita:
    b = db.query(Berita).options(*_LOAD_BERITA).filter(Berita.berita_id == bid).first()
    if not b:
        raise HTTPException(404, "Berita tidak ditemukan")
    return b


# ---------- Review pengajuan ----------
@router.put("/pengajuan/{pengajuan_id}", response_model=PengajuanOut,
            summary="Edit isi pengajuan sebelum diputuskan")
def edit_pengajuan(pengajuan_id: int, body: PengajuanUpdate, db: Session = Depends(get_db), _=Depends(admin_only)):
    p = ambil_pengajuan(db, pengajuan_id)
    _hanya_diproses(p)
    for k, v in body.model_dump(exclude_unset=True).items():
        setattr(p, k, v)
    db.commit()
    return ambil_pengajuan(db, pengajuan_id)


@router.post("/pengajuan/{pengajuan_id}/setujui", response_model=BeritaOut, status_code=201,
             summary="Setujui pengajuan -> otomatis terbit sebagai berita (tayang)")
def setujui(pengajuan_id: int, body: SetujuiIn, db: Session = Depends(get_db), admin: User = Depends(admin_only)):
    p = ambil_pengajuan(db, pengajuan_id)
    _hanya_diproses(p)
    tgl = body.tanggal_pelaksanaan or p.waktu_pelaksanaan.date()
    if tgl < today():
        raise HTTPException(422, "tanggal_pelaksanaan sudah lewat, tidak bisa dipublikasikan")
    b = Berita(pengajuan_id=p.pengajuan_id, penulis_id=admin.user_id,
               judul=body.judul or p.judul, isi=body.isi or p.deskripsi, kategori=p.kategori,
               tanggal_pelaksanaan=tgl, status="tayang")
    p.status = "diterima"
    p.direview_oleh = admin.user_id
    p.direview_pada = now()
    p.catatan_admin = body.catatan_admin
    db.add(b)
    db.commit()
    return _berita_or_404(db, b.berita_id)


@router.post("/pengajuan/{pengajuan_id}/tolak", response_model=PengajuanOut)
def tolak(pengajuan_id: int, body: TolakIn, db: Session = Depends(get_db), admin: User = Depends(admin_only)):
    p = ambil_pengajuan(db, pengajuan_id)
    _hanya_diproses(p)
    p.status = "ditolak"
    p.direview_oleh = admin.user_id
    p.direview_pada = now()
    p.catatan_admin = body.catatan_admin
    db.commit()
    return ambil_pengajuan(db, pengajuan_id)


# ---------- Kelola berita ----------
@router.post("/berita", response_model=BeritaOut, status_code=201,
             summary="Admin menulis berita resmi langsung (tanpa pengajuan)")
def buat_berita(body: BeritaCreate, db: Session = Depends(get_db), admin: User = Depends(admin_only)):
    if body.tanggal_pelaksanaan < today():
        raise HTTPException(422, "tanggal_pelaksanaan tidak boleh di masa lalu")
    b = Berita(penulis_id=admin.user_id, status="tayang", **body.model_dump())
    db.add(b)
    db.commit()
    return _berita_or_404(db, b.berita_id)


@router.get("/berita", response_model=list[BeritaOut], summary="Semua berita; status=arsip untuk lihat arsip")
def daftar_berita(status: Optional[str] = None, db: Session = Depends(get_db), _=Depends(admin_only)):
    q = db.query(Berita).options(*_LOAD_BERITA)
    if status:
        q = q.filter(Berita.status == status)
    return q.order_by(Berita.published_at.desc()).all()


@router.put("/berita/{berita_id}", response_model=BeritaOut)
def edit_berita(berita_id: int, body: BeritaUpdate, db: Session = Depends(get_db), _=Depends(admin_only)):
    b = _berita_or_404(db, berita_id)
    data = body.model_dump(exclude_unset=True)
    for k, v in data.items():
        setattr(b, k, v)
    if b.status == "tayang":
        if b.tanggal_pelaksanaan < today():
            raise HTTPException(422, "Berita tayang harus punya tanggal pelaksanaan hari ini/ke depan")
        b.archived_at = None
    elif "status" in data:
        b.archived_at = now()
    db.commit()
    return _berita_or_404(db, berita_id)


@router.post("/berita/{berita_id}/arsip", response_model=BeritaOut, summary="Take-down manual")
def arsipkan_manual(berita_id: int, db: Session = Depends(get_db), _=Depends(admin_only)):
    b = _berita_or_404(db, berita_id)
    b.status = "arsip"
    b.archived_at = now()
    db.commit()
    return b


# ---------- Statistik & job ----------
@router.get("/statistik", summary="Statistik views & ringkasan antrian")
def statistik(db: Session = Depends(get_db), _=Depends(admin_only)):
    peng = dict(db.query(PengajuanAcara.status, func.count()).group_by(PengajuanAcara.status).all())
    ber = dict(db.query(Berita.status, func.count()).group_by(Berita.status).all())
    total_views = db.query(func.coalesce(func.sum(Berita.jumlah_views), 0)).scalar()
    top = db.query(Berita).order_by(Berita.jumlah_views.desc()).limit(5).all()
    return {
        "pengajuan": {s: peng.get(s, 0) for s in ("diproses", "diterima", "ditolak")},
        "berita": {s: ber.get(s, 0) for s in ("tayang", "arsip")},
        "total_views": int(total_views),
        "berita_terpopuler": [{"berita_id": b.berita_id, "judul": b.judul, "jumlah_views": b.jumlah_views} for b in top],
    }


@router.post("/jobs/jalankan", summary="Jalankan manual proses 5.0 & 6.0 (arsip + pengingat)")
def jalankan_job(_=Depends(admin_only)):
    return jobs.jalankan_semua()
