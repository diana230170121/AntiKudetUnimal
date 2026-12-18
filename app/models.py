"""Model database - 1:1 dengan ERD AntiKudetUnimal."""
from sqlalchemy import (Boolean, Column, Date, DateTime, ForeignKey, Index,
                        Integer, String, Text, UniqueConstraint)
from sqlalchemy.orm import relationship

from .config import now
from .database import Base


class Ormawa(Base):
    __tablename__ = "ormawa"
    ormawa_id = Column(Integer, primary_key=True)
    nama_ormawa = Column(String(150), nullable=False, unique=True)
    jenis = Column(String(20), nullable=False)  # BEM/DPH/UKM/Paguyuban
    deskripsi = Column(Text, nullable=False, default="")

    users = relationship("User", back_populates="ormawa")
    pengajuan = relationship("PengajuanAcara", back_populates="ormawa")


class User(Base):
    __tablename__ = "users"
    user_id = Column(Integer, primary_key=True)
    ormawa_id = Column(Integer, ForeignKey("ormawa.ormawa_id"), nullable=True)  # null: admin/viewer
    nama = Column(String(120), nullable=False)
    email = Column(String(190), nullable=False, unique=True, index=True)
    password_hash = Column(String(255), nullable=False)
    role = Column(String(10), nullable=False)  # admin/user/viewer
    created_at = Column(DateTime, nullable=False, default=now)

    ormawa = relationship("Ormawa", back_populates="users")


class PengajuanAcara(Base):
    __tablename__ = "pengajuan_acara"
    pengajuan_id = Column(Integer, primary_key=True)
    user_id = Column(Integer, ForeignKey("users.user_id"), nullable=False)  # pengirim
    ormawa_id = Column(Integer, ForeignKey("ormawa.ormawa_id"), nullable=False)
    direview_oleh = Column(Integer, ForeignKey("users.user_id"), nullable=True)  # admin
    judul = Column(String(200), nullable=False)
    kategori = Column(String(10), nullable=False)  # formal/nonformal
    deskripsi = Column(Text, nullable=False)
    waktu_pelaksanaan = Column(DateTime, nullable=False)
    lokasi = Column(String(200), nullable=False)
    status = Column(String(10), nullable=False, default="diproses")  # diproses/diterima/ditolak
    catatan_admin = Column(Text, nullable=True)
    diajukan_pada = Column(DateTime, nullable=False, default=now)
    direview_pada = Column(DateTime, nullable=True)

    pengirim = relationship("User", foreign_keys=[user_id])
    reviewer = relationship("User", foreign_keys=[direview_oleh])
    ormawa = relationship("Ormawa", back_populates="pengajuan")
    lampiran = relationship("Lampiran", back_populates="pengajuan", cascade="all, delete-orphan")
    berita = relationship("Berita", back_populates="pengajuan", uselist=False)

    __table_args__ = (Index("ix_pengajuan_status", "status"),)

    @property
    def berita_id(self):
        return self.berita.berita_id if self.berita else None


class Lampiran(Base):
    __tablename__ = "lampiran"
    lampiran_id = Column(Integer, primary_key=True)
    pengajuan_id = Column(Integer, ForeignKey("pengajuan_acara.pengajuan_id"), nullable=False)
    file_path = Column(String(255), nullable=False)  # nama file relatif terhadap UPLOAD_DIR
    tipe_file = Column(String(10), nullable=False)  # poster/gambar

    pengajuan = relationship("PengajuanAcara", back_populates="lampiran")


class Berita(Base):
    __tablename__ = "berita"
    berita_id = Column(Integer, primary_key=True)
    pengajuan_id = Column(Integer, ForeignKey("pengajuan_acara.pengajuan_id"), nullable=True, unique=True)
    penulis_id = Column(Integer, ForeignKey("users.user_id"), nullable=False)  # admin
    judul = Column(String(200), nullable=False)
    isi = Column(Text, nullable=False)
    kategori = Column(String(10), nullable=False)  # formal/nonformal
    tanggal_pelaksanaan = Column(Date, nullable=False)  # wajib, dasar expiry
    status = Column(String(10), nullable=False, default="tayang")  # tayang/arsip
    published_at = Column(DateTime, nullable=False, default=now)
    archived_at = Column(DateTime, nullable=True)
    jumlah_views = Column(Integer, nullable=False, default=0)

    pengajuan = relationship("PengajuanAcara", back_populates="berita")
    penulis = relationship("User")
    interaksi = relationship("Interaksi", cascade="all, delete-orphan")

    __table_args__ = (Index("ix_berita_status_tgl", "status", "tanggal_pelaksanaan"),)

    @property
    def ormawa(self):
        return self.pengajuan.ormawa if self.pengajuan else None

    @property
    def lampiran(self):
        return self.pengajuan.lampiran if self.pengajuan else []


class Notifikasi(Base):
    __tablename__ = "notifikasi"
    notif_id = Column(Integer, primary_key=True)
    user_id = Column(Integer, ForeignKey("users.user_id"), nullable=False)
    berita_id = Column(Integer, ForeignKey("berita.berita_id"), nullable=True)
    tipe = Column(String(10), nullable=False)  # H-7/H-3/H-1/hari H
    sudah_dibaca = Column(Boolean, nullable=False, default=False)
    dikirim_pada = Column(DateTime, nullable=False, default=now)

    berita = relationship("Berita")

    __table_args__ = (
        UniqueConstraint("user_id", "berita_id", "tipe", name="uq_notif_user_berita_tipe"),
        Index("ix_notif_user", "user_id", "sudah_dibaca"),
    )

    @property
    def judul_berita(self):
        return self.berita.judul if self.berita else None

    @property
    def tanggal_pelaksanaan(self):
        return self.berita.tanggal_pelaksanaan if self.berita else None


class Interaksi(Base):
    __tablename__ = "interaksi"
    interaksi_id = Column(Integer, primary_key=True)
    berita_id = Column(Integer, ForeignKey("berita.berita_id"), nullable=False)
    user_id = Column(Integer, ForeignKey("users.user_id"), nullable=False)
    tipe = Column(String(10), nullable=False)  # like/komentar/share
    isi_komentar = Column(Text, nullable=True)
    created_at = Column(DateTime, nullable=False, default=now)

    user = relationship("User")

    @property
    def nama_user(self):
        return self.user.nama if self.user else None


class ViewLog(Base):
    __tablename__ = "view_log"
    view_id = Column(Integer, primary_key=True)
    berita_id = Column(Integer, ForeignKey("berita.berita_id"), nullable=False)
    user_id = Column(Integer, ForeignKey("users.user_id"), nullable=True)  # null: tamu
    dilihat_pada = Column(DateTime, nullable=False, default=now)
