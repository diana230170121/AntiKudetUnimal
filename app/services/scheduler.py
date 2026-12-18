from zoneinfo import ZoneInfo

from apscheduler.schedulers.background import BackgroundScheduler
from apscheduler.triggers.cron import CronTrigger

from .jobs import job_arsip, job_pengingat


def start_scheduler() -> BackgroundScheduler:
    sch = BackgroundScheduler(timezone=ZoneInfo("Asia/Jakarta"))
    sch.add_job(job_arsip, CronTrigger(hour=0, minute=5), id="arsip_harian", replace_existing=True)
    sch.add_job(job_pengingat, CronTrigger(hour=6, minute=0), id="pengingat_harian", replace_existing=True)
    sch.start()
    return sch
