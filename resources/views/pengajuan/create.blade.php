@extends('layouts.app')

@section('judul', 'Ajukan Berita - ' . $ormawa->nama_ormawa)

@section('isi')
<h1>Pengajuan Berita Acara</h1>

<p>
    <a href="{{ route('pengajuan.pilih', $jenis) }}">
        &larr; Ganti {{ $label }}
    </a>
</p>

<p>
    Diajukan atas nama:
    <strong>{{ $ormawa->nama_ormawa }}</strong>
</p>

<form method="POST"
      action="{{ route('pengajuan.kirim', [$jenis, $ormawa]) }}"
      enctype="multipart/form-data">
    @csrf

    <label>
        Jenis kegiatan
        <select name="kategori" required>
            <option value="formal" @selected(old('kategori') === 'formal')>
                Formal
            </option>
            <option value="nonformal" @selected(old('kategori') === 'nonformal')>
                Nonformal
            </option>
        </select>
    </label>

    <label>
        Nama kegiatan
        <input
            name="judul"
            value="{{ old('judul') }}"
            required
            maxlength="200"
        >
    </label>

    <label>
        Deskripsi kegiatan
        <textarea
            name="deskripsi"
            rows="6"
            required
        >{{ old('deskripsi') }}</textarea>
    </label>

    <label>
        Waktu dan tanggal
        <input
            type="datetime-local"
            name="waktu_pelaksanaan"
            value="{{ old('waktu_pelaksanaan') }}"
            required
        >
    </label>

    <label>
        Lokasi acara
        <input
            name="lokasi"
            value="{{ old('lokasi') }}"
            required
            maxlength="200"
        >
    </label>

    {{-- BUKTI KEANGGOTAAN / SK --}}
    <label>
        Bukti Keanggotaan: Surat Keputusan (SK)
        <input
            type="file"
            name="bukti_keanggotaan"
            accept=".pdf,.jpg,.jpeg,.png"
            required
        >
    </label>

    <small>
        Upload Surat Keputusan (SK) sebagai bukti keanggotaan.
        Format PDF/JPG/PNG, maksimal 4 MB.
    </small>

    {{-- POSTER KEGIATAN --}}
    <label>
        Poster kegiatan (JPG/PNG/WEBP/PDF, maks. 4 MB)
        <input
            type="file"
            name="poster"
            accept="image/*,.pdf"
            required
        >
    </label>

    <button type="submit">Kirim</button>
</form>
@endsection