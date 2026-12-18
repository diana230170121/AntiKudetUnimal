@extends('layouts.admin')
@section('judul', 'Review: ' . $pengajuan->judul)
@section('isi')
<h1>{{ $pengajuan->judul }}</h1>
<p>Status: @include('partials.status', ['status' => $pengajuan->status])
   | Pengaju: {{ $pengajuan->user->nama ?? '-' }} ({{ $pengajuan->user->email ?? '-' }})
   | Ormawa: {{ $pengajuan->ormawa->nama_ormawa ?? '-' }} ({{ $pengajuan->ormawa->jenis ?? '' }})</p>

@include('partials.lampiran', ['lampiran' => $pengajuan->lampiran])

@if ($pengajuan->status === 'diproses')
    {{-- Satu formulir data: bisa diedit, lalu Simpan atau langsung Setujui (isi formulir yang dipakai). --}}
    <form method="POST" action="{{ route('admin.pengajuan.ubah', $pengajuan) }}">
        @csrf
        <label>Jenis kegiatan
            <select name="kategori">
                <option value="formal" @selected(old('kategori', $pengajuan->kategori) === 'formal')>Formal</option>
                <option value="nonformal" @selected(old('kategori', $pengajuan->kategori) === 'nonformal')>Nonformal</option>
            </select>
        </label>
        <label>Nama kegiatan <input name="judul" value="{{ old('judul', $pengajuan->judul) }}" required></label>
        <label>Deskripsi kegiatan <textarea name="deskripsi" rows="6" required>{{ old('deskripsi', $pengajuan->deskripsi) }}</textarea></label>
        <label>Waktu dan tanggal
            <input type="datetime-local" name="waktu_pelaksanaan" value="{{ old('waktu_pelaksanaan', $pengajuan->waktu_pelaksanaan->format('Y-m-d\TH:i')) }}" required>
        </label>
        <label>Lokasi acara <input name="lokasi" value="{{ old('lokasi', $pengajuan->lokasi) }}" required></label>
        <label>Catatan untuk user (opsional) <input name="catatan_admin" value="{{ old('catatan_admin') }}"></label>

        <button type="submit">Simpan edit</button>
        <button type="submit" formaction="{{ route('admin.pengajuan.setujui', $pengajuan) }}"
                onclick="return confirm('Setujui dan langsung tayangkan sebagai berita?')">Disetujui &amp; tayangkan</button>
    </form>

    <h2>Tolak</h2>
    <form method="POST" action="{{ route('admin.pengajuan.tolak', $pengajuan) }}">
        @csrf
        <label>Alasan penolakan (status user otomatis menjadi "Ditolak") <textarea name="catatan_admin" rows="3" required></textarea></label>
        <button type="submit">Ditolak</button>
    </form>
@else
    <dl>
        <dt>Jenis kegiatan</dt><dd>{{ ucfirst($pengajuan->kategori) }}</dd>
        <dt>Waktu</dt><dd>{{ $pengajuan->waktu_pelaksanaan->format('d-m-Y H:i') }}</dd>
        <dt>Lokasi</dt><dd>{{ $pengajuan->lokasi }}</dd>
        <dt>Deskripsi</dt><dd>{!! nl2br(e($pengajuan->deskripsi)) !!}</dd>
        <dt>Direview</dt><dd>{{ optional($pengajuan->direview_pada)->format('d-m-Y H:i') }}</dd>
        @if ($pengajuan->catatan_admin)<dt>Catatan</dt><dd>{{ $pengajuan->catatan_admin }}</dd>@endif
    </dl>
    @if ($pengajuan->berita)<p><a href="{{ route('admin.berita.lihat', $pengajuan->berita) }}">Lihat berita</a></p>@endif
@endif
<p><a href="{{ route('admin.pengajuan') }}">&larr; Kembali ke daftar pengajuan</a></p>
@endsection
