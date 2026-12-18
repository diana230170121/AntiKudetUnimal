/* Mengaktifkan Web Push: izin browser + Service Worker + Push API. Hanya jalan untuk user yang login. */
(function () {
    const banner = document.getElementById('banner-push');
    if (!banner) return; // tamu/viewer: tidak ada notifikasi

    const teks = document.getElementById('teks-push');
    const tombol = document.getElementById('tombol-push');
    const kunci = banner.dataset.kunci;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const mendukung = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };

    function kunciKeBytes(b64) {
        const pad = '='.repeat((4 - (b64.length % 4)) % 4);
        const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    async function daftarkan() {
        const reg = await navigator.serviceWorker.register('/sw.js');
        await navigator.serviceWorker.ready;
        let sub = await reg.pushManager.getSubscription();
        if (!sub) {
            sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: kunciKeBytes(kunci) });
        }
        // Dikirim di setiap kunjungan: perangkat yang sama otomatis terhubung ke akun yang sedang login.
        const j = sub.toJSON();
        await fetch(banner.dataset.simpan, {
            method: 'POST', headers, credentials: 'same-origin',
            body: JSON.stringify({ endpoint: j.endpoint, keys: j.keys, contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0] }),
        });
    }

    async function mulai() {
        if (!kunci) return;                       // VAPID belum disetel di server -> sembunyikan
        if (!mendukung) {
            banner.hidden = false; tombol.hidden = true;
            teks.textContent = 'Browser ini belum mendukung notifikasi. Di iPhone: buka lewat Safari, pilih Bagikan > Tambahkan ke Layar Utama, lalu buka aplikasinya.';
            return;
        }
        if (Notification.permission === 'granted') {
            banner.hidden = true;
            try { await daftarkan(); } catch (e) { console.warn('Push gagal didaftarkan', e); }
        } else if (Notification.permission === 'denied') {
            banner.hidden = false; tombol.hidden = true;
            teks.textContent = 'Notifikasi diblokir di browser. Buka pengaturan situs lalu izinkan Notifikasi agar pengingat acara masuk.';
        } else {
            banner.hidden = false;
        }
    }

    tombol.addEventListener('click', async () => {
        const hasil = await Notification.requestPermission();
        if (hasil === 'granted') { banner.hidden = true; try { await daftarkan(); } catch (e) { console.warn(e); } }
        else { mulai(); }
    });

    // Logout: lepas langganan perangkat ini supaya tidak menerima notifikasi akun yang sudah keluar.
    const formLogout = document.getElementById('form-logout');
    if (formLogout && mendukung) {
        formLogout.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const reg = await navigator.serviceWorker.getRegistration('/sw.js');
                const sub = reg && await reg.pushManager.getSubscription();
                if (sub) {
                    await fetch(banner.dataset.hapus, { method: 'DELETE', headers, credentials: 'same-origin', body: JSON.stringify({ endpoint: sub.endpoint }) });
                    await sub.unsubscribe();
                }
            } catch (err) { /* tetap lanjut logout */ }
            formLogout.submit();
        });
    }

    mulai();
})();
