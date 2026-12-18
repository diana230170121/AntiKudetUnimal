from contextlib import asynccontextmanager

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles

from .config import ENABLE_SCHEDULER, UPLOAD_DIR
from .database import Base, engine
from .routers import admin, auth, berita, notifikasi, pengajuan
from .services import jobs


@asynccontextmanager
async def lifespan(app: FastAPI):
    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)
    Base.metadata.create_all(engine)
    scheduler = None
    if ENABLE_SCHEDULER:
        from .services.scheduler import start_scheduler
        jobs.jalankan_semua()  # catch-up jika server mati saat jadwal cron lewat
        scheduler = start_scheduler()
    yield
    if scheduler:
        scheduler.shutdown(wait=False)


app = FastAPI(
    title="AntiKudetUnimal API",
    description="Satu platform untuk semua info internal Unimal - backend (ERD + DFD Level 1).",
    version="1.0.0",
    lifespan=lifespan,
)

app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"])

UPLOAD_DIR.mkdir(parents=True, exist_ok=True)
app.mount("/uploads", StaticFiles(directory=str(UPLOAD_DIR)), name="uploads")

for r in (auth.router, pengajuan.router, admin.router, berita.router, notifikasi.router):
    app.include_router(r)


@app.get("/", tags=["Health"])
def root():
    return {"app": "AntiKudetUnimal API", "docs": "/docs"}
