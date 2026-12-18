@extends('layouts.app')
@section('judul', $pengajuan->judul)
@section('isi')
<h1>{{ $pengajuan->judul }}</h1>
<dl>
    <dt>Status</dt><dd>@include('partials.status', ['status' => $pengajuan->status])</dd>
    <dt>Ormawa</dt><dd>{{ $pengajuan->ormawa->nama_ormawa ?? '-' }}</dd>
    <dt>Jenis kegiatan</dt><dd>{{ ucfirst($pengajuan->kategori) }}</dd>
    <dt>Waktu</dt><dd>{{ $pengajuan->waktu_pelaksanaan->format('d-m-Y H:i') }}</dd>
    <dt>Lokasi</dt><dd>{{ $pengajuan->lokasi }}</dd>
    <dt>Deskripsi</dt><dd>{!! nl2br(e($pengajuan->deskripsi)) !!}</dd>
    @if ($pengajuan->catatan_admin)<dt>Catatan admin</dt><dd>{{ $pengajuan->catatan_admin }}</dd>@endif
</dl>

@include('partials.lampiran', ['lampiran' => $pengajuan->lampiran])

@if ($pengajuan->berita && $pengajuan->berita->status === 'tayang' && $pengajuan->waktu_pelaksanaan->isFuture())
    <p><a href="{{ route('berita.lihat', $pengajuan->berita) }}">Lihat berita yang tayang</a></p>
@endif

@if ($pengajuan->status === 'diproses')
    <form method="POST" action="{{ route('pengajuan.hapus', $pengajuan) }}" onsubmit="return confirm('Hapus pengajuan ini?')">
        @csrf @method('DELETE')
        <button type="submit">Batalkan pengajuan</button>
    </form>
@endif
<p><a href="{{ route('pengajuan.saya') }}">Kembali</a></p>
@endsection
