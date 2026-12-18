"""Isi data awal:  python -m app.seed"""
from .database import Base, SessionLocal, engine
from .models import Ormawa, User
from .security import hash_password


def run():
    Base.metadata.create_all(engine)
    with SessionLocal() as db:
        if db.query(User).count():
            print("Data sudah ada, seed dilewati.")
            return
        bem = Ormawa(nama_ormawa="BEM Universitas", jenis="BEM", deskripsi="Badan Eksekutif Mahasiswa Unimal")
        ukm = Ormawa(nama_ormawa="UKM Seni", jenis="UKM", deskripsi="Unit Kegiatan Mahasiswa bidang seni")
        db.add_all([bem, ukm])
        db.flush()
        db.add_all([
            User(nama="Admin", email="admin@unimal.ac.id", password_hash=hash_password("admin123"), role="admin"),
            User(nama="Humas BEM", email="bem@unimal.ac.id", password_hash=hash_password("bem12345"),
                 role="user", ormawa_id=bem.ormawa_id),
            User(nama="Humas UKM Seni", email="ukmseni@unimal.ac.id", password_hash=hash_password("ukm12345"),
                 role="user", ormawa_id=ukm.ormawa_id),
            User(nama="Mahasiswa Contoh", email="mhs@unimal.ac.id", password_hash=hash_password("mhs12345"), role="viewer"),
        ])
        db.commit()
        print("Seed selesai. Admin: admin@unimal.ac.id / admin123 (GANTI di produksi!)")


if __name__ == "__main__":
    run()
