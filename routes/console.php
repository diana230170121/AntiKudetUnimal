<?php

use Illuminate\Support\Facades\Schedule;

// Arsip otomatis: tiap menit cek berita yang tanggal + jam acaranya sudah lewat.
Schedule::command('berita:arsipkan')->everyMinute()->withoutOverlapping();
// Pengingat H-7 s/d hari-H (Web Push + database), tiap pagi 07:00 WIB.
Schedule::command('notifikasi:kirim')->dailyAt('07:00');
// Bersihkan akun yang tidak memverifikasi email.
Schedule::command('akun:bersihkan')->hourly();
