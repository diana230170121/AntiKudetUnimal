from datetime import date, datetime
from typing import Literal, Optional

from pydantic import (BaseModel, ConfigDict, EmailStr, Field, computed_field,
                      field_validator)

from .config import to_naive_wib

Kategori = Literal["formal", "nonformal"]
JenisOrmawa = Literal["BEM", "DPH", "UKM", "Paguyuban"]


class ORM(BaseModel):
    model_config = ConfigDict(from_attributes=True)


# ---------- Auth / User (1.0) ----------
class RegisterIn(BaseModel):
    nama: str = Field(min_length=2, max_length=120)
    email: EmailStr
    password: str = Field(min_length=6, max_length=128)


class LoginIn(BaseModel):
    email: EmailStr
    password: str


class TokenOut(BaseModel):
    access_token: str
    token_type: str = "bearer"


class OrmawaIn(BaseModel):
    nama_ormawa: str = Field(min_length=2, max_length=150)
    jenis: JenisOrmawa
    deskripsi: str = ""


class OrmawaOut(ORM):
    ormawa_id: int
    nama_ormawa: str
    jenis: str
    deskripsi: str


class UserCreateAdmin(BaseModel):
    nama: str = Field(min_length=2, max_length=120)
    email: EmailStr
    password: str = Field(min_length=6, max_length=128)
    role: Literal["admin", "user"]
    ormawa_id: Optional[int] = None  # wajib untuk role user


class UserOut(ORM):
    user_id: int
    nama: str
    email: EmailStr
    role: str
    ormawa_id: Optional[int]
    ormawa: Optional[OrmawaOut] = None
    created_at: datetime


# ---------- Pengajuan (2.0) ----------
class LampiranOut(ORM):
    lampiran_id: int
    file_path: str
    tipe_file: str

    @computed_field
    @property
    def url(self) -> str:
        return f"/uploads/{self.file_path}"


class PengajuanCreate(BaseModel):
    judul: str = Field(min_length=3, max_length=200)
    kategori: Kategori
    deskripsi: str = Field(min_length=1)
    waktu_pelaksanaan: datetime
    lokasi: str = Field(min_length=1, max_length=200)

    @field_validator("waktu_pelaksanaan")
    @classmethod
    def _norm(cls, v):
        return to_naive_wib(v)


class PengajuanUpdate(BaseModel):
    judul: Optional[str] = Field(default=None, min_length=3, max_length=200)
    kategori: Optional[Kategori] = None
    deskripsi: Optional[str] = Field(default=None, min_length=1)
    waktu_pelaksanaan: Optional[datetime] = None
    lokasi: Optional[str] = Field(default=None, min_length=1, max_length=200)

    @field_validator("waktu_pelaksanaan")
    @classmethod
    def _norm(cls, v):
        return to_naive_wib(v) if v else v


class PengajuanOut(ORM):
    pengajuan_id: int
    user_id: int
    ormawa_id: int
    direview_oleh: Optional[int]
    judul: str
    kategori: str
    deskripsi: str
    waktu_pelaksanaan: datetime
    lokasi: str
    status: str
    catatan_admin: Optional[str]
    diajukan_pada: datetime
    direview_pada: Optional[datetime]
    berita_id: Optional[int] = None
    ormawa: Optional[OrmawaOut] = None
    lampiran: list[LampiranOut] = []


# ---------- Review & publikasi (3.0) ----------
class SetujuiIn(BaseModel):
    """Semua opsional: default diambil dari data pengajuan."""
    judul: Optional[str] = Field(default=None, min_length=3, max_length=200)
    isi: Optional[str] = Field(default=None, min_length=1)
    tanggal_pelaksanaan: Optional[date] = None
    catatan_admin: Optional[str] = None


class TolakIn(BaseModel):
    catatan_admin: str = Field(min_length=3)


class BeritaCreate(BaseModel):
    """Berita resmi yang ditulis langsung admin (tanpa pengajuan)."""
    judul: str = Field(min_length=3, max_length=200)
    isi: str = Field(min_length=1)
    kategori: Kategori
    tanggal_pelaksanaan: date


class BeritaUpdate(BaseModel):
    judul: Optional[str] = Field(default=None, min_length=3, max_length=200)
    isi: Optional[str] = Field(default=None, min_length=1)
    kategori: Optional[Kategori] = None
    tanggal_pelaksanaan: Optional[date] = None
    status: Optional[Literal["tayang", "arsip"]] = None


# ---------- Tampil & cari (4.0) ----------
class BeritaOut(ORM):
    berita_id: int
    pengajuan_id: Optional[int]
    judul: str
    isi: str
    kategori: str
    tanggal_pelaksanaan: date
    status: str
    published_at: datetime
    archived_at: Optional[datetime]
    jumlah_views: int
    ormawa: Optional[OrmawaOut] = None
    lampiran: list[LampiranOut] = []


class BeritaDetail(BeritaOut):
    jumlah_like: int = 0
    jumlah_komentar: int = 0
    jumlah_share: int = 0
    sudah_like: bool = False


class Page(BaseModel):
    total: int
    page: int
    size: int
    items: list[BeritaOut]


class InteraksiIn(BaseModel):
    tipe: Literal["like", "komentar", "share"]
    isi_komentar: Optional[str] = Field(default=None, max_length=1000)


class InteraksiOut(ORM):
    interaksi_id: int
    berita_id: int
    user_id: int
    nama_user: Optional[str]
    tipe: str
    isi_komentar: Optional[str]
    created_at: datetime


# ---------- Notifikasi (5.0) ----------
class NotifikasiOut(ORM):
    notif_id: int
    berita_id: Optional[int]
    judul_berita: Optional[str]
    tanggal_pelaksanaan: Optional[date]
    tipe: str
    sudah_dibaca: bool
    dikirim_pada: datetime
