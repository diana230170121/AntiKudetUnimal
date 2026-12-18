"""Proses 1.0 - Autentikasi & hak akses (D1: USERS + ORMAWA)."""
from fastapi import APIRouter, Depends, HTTPException
from fastapi.security import OAuth2PasswordRequestForm
from sqlalchemy.orm import Session

from ..database import get_db
from ..deps import get_current_user, require_roles
from ..models import Ormawa, User
from ..schemas import (LoginIn, OrmawaIn, OrmawaOut, RegisterIn, TokenOut,
                       UserCreateAdmin, UserOut)
from ..security import create_access_token, hash_password, verify_password

router = APIRouter(tags=["1.0 Auth & Hak Akses"])


def _login(db: Session, email: str, password: str) -> TokenOut:
    user = db.query(User).filter(User.email == email.lower()).first()
    if not user or not verify_password(password, user.password_hash):
        raise HTTPException(401, "Email atau password salah")
    return TokenOut(access_token=create_access_token(user.user_id, user.role))


@router.post("/auth/register", response_model=UserOut, status_code=201,
             summary="Daftar akun viewer (mahasiswa/civitas)")
def register(body: RegisterIn, db: Session = Depends(get_db)):
    email = body.email.lower()
    if db.query(User).filter(User.email == email).first():
        raise HTTPException(409, "Email sudah terdaftar")
    user = User(nama=body.nama, email=email, password_hash=hash_password(body.password), role="viewer")
    db.add(user)
    db.commit()
    return user


@router.post("/auth/login", response_model=TokenOut)
def login(body: LoginIn, db: Session = Depends(get_db)):
    return _login(db, body.email, body.password)


@router.post("/auth/token", response_model=TokenOut, include_in_schema=True,
             summary="Login form OAuth2 (untuk tombol Authorize di Swagger)")
def login_form(form: OAuth2PasswordRequestForm = Depends(), db: Session = Depends(get_db)):
    return _login(db, form.username, form.password)


@router.get("/auth/me", response_model=UserOut)
def me(user: User = Depends(get_current_user)):
    return user


# ---- ORMAWA (data akun user ormawa) ----
@router.get("/ormawa", response_model=list[OrmawaOut], summary="Daftar ormawa (publik, untuk filter)")
def list_ormawa(db: Session = Depends(get_db)):
    return db.query(Ormawa).order_by(Ormawa.nama_ormawa).all()


@router.post("/ormawa", response_model=OrmawaOut, status_code=201)
def create_ormawa(body: OrmawaIn, db: Session = Depends(get_db), _=Depends(require_roles("admin"))):
    if db.query(Ormawa).filter(Ormawa.nama_ormawa == body.nama_ormawa).first():
        raise HTTPException(409, "Nama ormawa sudah ada")
    o = Ormawa(**body.model_dump())
    db.add(o)
    db.commit()
    return o


@router.put("/ormawa/{ormawa_id}", response_model=OrmawaOut)
def update_ormawa(ormawa_id: int, body: OrmawaIn, db: Session = Depends(get_db), _=Depends(require_roles("admin"))):
    o = db.get(Ormawa, ormawa_id)
    if not o:
        raise HTTPException(404, "Ormawa tidak ditemukan")
    for k, v in body.model_dump().items():
        setattr(o, k, v)
    db.commit()
    return o


@router.delete("/ormawa/{ormawa_id}", status_code=204)
def delete_ormawa(ormawa_id: int, db: Session = Depends(get_db), _=Depends(require_roles("admin"))):
    o = db.get(Ormawa, ormawa_id)
    if not o:
        raise HTTPException(404, "Ormawa tidak ditemukan")
    if o.users or o.pengajuan:
        raise HTTPException(409, "Ormawa masih dipakai user/pengajuan, tidak bisa dihapus")
    db.delete(o)
    db.commit()


# ---- Manajemen akun oleh admin ----
@router.post("/admin/users", response_model=UserOut, status_code=201,
             summary="Admin membuat akun admin / user ormawa")
def admin_create_user(body: UserCreateAdmin, db: Session = Depends(get_db), _=Depends(require_roles("admin"))):
    if body.role == "user":
        if not body.ormawa_id or not db.get(Ormawa, body.ormawa_id):
            raise HTTPException(422, "User ormawa wajib punya ormawa_id yang valid")
    else:
        body.ormawa_id = None
    email = body.email.lower()
    if db.query(User).filter(User.email == email).first():
        raise HTTPException(409, "Email sudah terdaftar")
    u = User(nama=body.nama, email=email, password_hash=hash_password(body.password),
             role=body.role, ormawa_id=body.ormawa_id)
    db.add(u)
    db.commit()
    return u


@router.get("/admin/users", response_model=list[UserOut])
def admin_list_users(role: str | None = None, db: Session = Depends(get_db), _=Depends(require_roles("admin"))):
    q = db.query(User)
    if role:
        q = q.filter(User.role == role)
    return q.order_by(User.user_id).all()
