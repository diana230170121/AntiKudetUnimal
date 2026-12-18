import uuid

from fastapi import HTTPException, UploadFile

from ..config import MAX_UPLOAD_MB, UPLOAD_DIR

_SIGNATURES = {
    ".png": lambda b: b.startswith(b"\x89PNG\r\n\x1a\n"),
    ".jpg": lambda b: b.startswith(b"\xff\xd8\xff"),
    ".jpeg": lambda b: b.startswith(b"\xff\xd8\xff"),
    ".webp": lambda b: b[:4] == b"RIFF" and b[8:12] == b"WEBP",
}


async def simpan_gambar(file: UploadFile) -> str:
    """Validasi (ekstensi, ukuran, magic bytes) lalu simpan; return nama file."""
    ext = "." + (file.filename or "").rsplit(".", 1)[-1].lower() if "." in (file.filename or "") else ""
    if ext not in _SIGNATURES:
        raise HTTPException(400, "Format file harus png/jpg/jpeg/webp")
    data = await file.read()
    if len(data) > MAX_UPLOAD_MB * 1024 * 1024:
        raise HTTPException(413, f"Ukuran file maksimal {MAX_UPLOAD_MB} MB")
    if not _SIGNATURES[ext](data):
        raise HTTPException(400, "Isi file tidak sesuai format gambar")
    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)
    nama = f"{uuid.uuid4().hex}{ext}"
    (UPLOAD_DIR / nama).write_bytes(data)
    return nama


def hapus_file(nama: str) -> None:
    try:
        (UPLOAD_DIR / nama).unlink(missing_ok=True)
    except OSError:
        pass
