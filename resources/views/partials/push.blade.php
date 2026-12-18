{{-- Ajakan mengaktifkan notifikasi (izin browser). Ditampilkan/disembunyikan oleh public/js/push.js --}}
<div id="banner-push" class="info" hidden data-kunci="{{ config('antikudet.vapid.public') }}"
     data-simpan="{{ route('push.simpan') }}" data-hapus="{{ route('push.hapus') }}">
    <span id="teks-push">Aktifkan notifikasi agar pengingat acara tetap masuk walau web tidak dibuka.</span>
    <button type="button" id="tombol-push">Izinkan notifikasi</button>
</div>
