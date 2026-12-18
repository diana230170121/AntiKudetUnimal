@extends('layouts.app')
@section('judul', 'Pengajuan Berita - ' . $label)
@section('isi')
<h1>Pengajuan Berita: {{ $label }}</h1>
<p><a href="{{ route('dashboard.bagian', $jenis) }}">&larr; Kembali</a></p>

<form method="GET" id="form-pilih" action="#">
    <label>Pilih {{ $label }}
        <select id="pilih-ormawa" required>
            <option value="">-- pilih --</option>
            @foreach ($ormawa as $o)
                <option value="{{ route('pengajuan.baru', [$jenis, $o]) }}">{{ $o->nama_ormawa }}</option>
            @endforeach
        </select>
    </label>
    <noscript><p>Aktifkan JavaScript agar langsung diarahkan ke formulir.</p></noscript>
    <button type="submit">Lanjut</button>
</form>
<script>
    // Setelah memilih satu opsi, langsung diarahkan ke template pengajuan.
    const pilih = document.getElementById('pilih-ormawa');
    pilih.addEventListener('change', () => { if (pilih.value) location.href = pilih.value; });
    document.getElementById('form-pilih').addEventListener('submit', e => {
        e.preventDefault(); if (pilih.value) location.href = pilih.value;
    });
</script>
@endsection
