from typing import Optional

import jwt
from fastapi import Depends, HTTPException, status
from fastapi.security import OAuth2PasswordBearer
from sqlalchemy.orm import Session

from .database import get_db
from .models import User
from .security import decode_token

oauth2 = OAuth2PasswordBearer(tokenUrl="auth/token", auto_error=False)


def get_optional_user(token: Optional[str] = Depends(oauth2), db: Session = Depends(get_db)) -> Optional[User]:
    """Untuk endpoint publik: tamu boleh (None), tapi token salah ditolak."""
    if not token:
        return None
    try:
        uid = decode_token(token)
    except (jwt.PyJWTError, KeyError, ValueError):
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, "Token tidak valid atau kedaluwarsa",
                            headers={"WWW-Authenticate": "Bearer"})
    user = db.get(User, uid)
    if not user:
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, "User tidak ditemukan")
    return user


def get_current_user(user: Optional[User] = Depends(get_optional_user)) -> User:
    if not user:
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, "Harus login",
                            headers={"WWW-Authenticate": "Bearer"})
    return user


def require_roles(*roles: str):
    def checker(user: User = Depends(get_current_user)) -> User:
        if user.role not in roles:
            raise HTTPException(status.HTTP_403_FORBIDDEN, "Tidak punya hak akses")
        return user
    return checker
