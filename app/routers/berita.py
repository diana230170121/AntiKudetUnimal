"""Proses 4.0 - Tampil & cari berita (D3: BERITA, D5: VIEW_LOG) + interaksi."""
from typing import Optional

from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy import func, or_
from sqlalchemy.orm import Session, selectinload

from ..database import get_db
from ..deps import get_current_user, get_optional_user
from ..models import Berita, Interaksi, PengajuanAcara, User, ViewLog
from ..schemas import BeritaDetail, InteraksiIn, InteraksiOut, Page

router = APIRouter(prefix="/berita", tags=["4.0 Tampil & Cari Berita"])

_LOAD = (selectinload(Berita.pengajuan).selectinload(PengajuanAcara.ormawa),
         selectinload(Berita.pengajuan).selectinload(PengajuanAcara.lampiran))


def _tayang_or_404(db: Session, bid: int, user: Optional[User]) -> Berita:
    b = db.query(Berita).options(*_LOAD).filter(Berita.berita_id == bid).first()
    if not b or (b.status != "tayang" and not (user and user.role == "admin")):
        raise HTTPException(404, "Berita tidak ditemukan")
    return b


@router.get("", response_model=Page, summary="Daftar berita tayang (cari & filter)")
def daftar(q: Optional[str] = Query(None, description="kata kunci judul/isi"),
           kategori: Optional[str] = Query(None, pattern="^(formal|nonformal)$"),
           ormawa_id: Optional[int] = None,
           page: int = Query(1, ge=1), size: int = Query(10, ge=1, le=50),
           db: Session = Depends(get_db)):
    query = db.query(Berita).filter(Berita.status == "tayang")
    if q:
        like = f"%{q}%"
        query = query.filter(or_(Berita.judul.ilike(like), Berita.isi.ilike(like)))
    if kategori:
        query = query.filter(Berita.kategori == kategori)
    if ormawa_id:
        query = query.join(PengajuanAcara, Berita.pengajuan_id == PengajuanAcara.pengajuan_id) \
                     .filter(PengajuanAcara.ormawa_id == ormawa_id)
    total = query.count()
    items = (query.options(*_LOAD).order_by(Berita.tanggal_pelaksanaan.asc(), Berita.berita_id.desc())
             .offset((page - 1) * size).limit(size).all())
    return Page(total=total, page=page, size=size, items=items)


@router.get("/{berita_id}", response_model=BeritaDetail, summary="Detail berita (otomatis mencatat view)")
def detail(berita_id: int, db: Session = Depends(get_db), user: Optional[User] = Depends(get_optional_user)):
    b = _tayang_or_404(db, berita_id, user)
    if not (user and user.role == "admin"):  # view admin tidak dihitung
        db.add(ViewLog(berita_id=b.berita_id, user_id=user.user_id if user else None))
        db.query(Berita).filter(Berita.berita_id == b.berita_id).update({Berita.jumlah_views: Berita.jumlah_views + 1})
        db.commit()
        db.refresh(b)
    hitung = dict(db.query(Interaksi.tipe, func.count()).filter(Interaksi.berita_id == berita_id)
                  .group_by(Interaksi.tipe).all())
    out = BeritaDetail.model_validate(b)
    out.jumlah_like = hitung.get("like", 0)
    out.jumlah_komentar = hitung.get("komentar", 0)
    out.jumlah_share = hitung.get("share", 0)
    if user:
        out.sudah_like = db.query(Interaksi).filter(
            Interaksi.berita_id == berita_id, Interaksi.user_id == user.user_id, Interaksi.tipe == "like").first() is not None
    return out


# ---------- Interaksi (like / komentar / share) ----------
@router.post("/{berita_id}/interaksi", response_model=InteraksiOut, status_code=201)
def tambah_interaksi(berita_id: int, body: InteraksiIn, db: Session = Depends(get_db),
                     user: User = Depends(get_current_user)):
    _tayang_or_404(db, berita_id, None)
    if body.tipe == "komentar" and not (body.isi_komentar and body.isi_komentar.strip()):
        raise HTTPException(422, "isi_komentar wajib untuk tipe komentar")
    if body.tipe == "like" and db.query(Interaksi).filter(
            Interaksi.berita_id == berita_id, Interaksi.user_id == user.user_id, Interaksi.tipe == "like").first():
        raise HTTPException(409, "Sudah like")
    i = Interaksi(berita_id=berita_id, user_id=user.user_id, tipe=body.tipe,
                  isi_komentar=body.isi_komentar.strip() if body.tipe == "komentar" else None)
    db.add(i)
    db.commit()
    db.refresh(i)
    return i


@router.delete("/{berita_id}/like", status_code=204, summary="Batalkan like")
def batal_like(berita_id: int, db: Session = Depends(get_db), user: User = Depends(get_current_user)):
    n = db.query(Interaksi).filter(Interaksi.berita_id == berita_id, Interaksi.user_id == user.user_id,
                                   Interaksi.tipe == "like").delete()
    if not n:
        raise HTTPException(404, "Belum like")
    db.commit()


@router.get("/{berita_id}/komentar", response_model=list[InteraksiOut])
def daftar_komentar(berita_id: int, db: Session = Depends(get_db), user: Optional[User] = Depends(get_optional_user)):
    _tayang_or_404(db, berita_id, user)
    return (db.query(Interaksi).options(selectinload(Interaksi.user))
            .filter(Interaksi.berita_id == berita_id, Interaksi.tipe == "komentar")
            .order_by(Interaksi.created_at.asc()).all())
