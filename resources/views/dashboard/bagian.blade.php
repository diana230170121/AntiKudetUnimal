@extends('layouts.app')
@section('judul', $label)
@section('isi')
<h1>{{ $label }}</h1>
<p><a href="{{ route('dashboard') }}">&larr; Dashboard</a> |
   <a href="{{ route('pengajuan.pilih', $jenis) }}"><strong>+ Pengajuan berita ke admin</strong></a></p>

<h2>Berita yang sudah ada</h2>
@forelse ($berita as $b)
    <article>
        <h3><a href="{{ route('berita.lihat', $b) }}">{{ $b->judul }}</a></h3>
        <p>{{ $b->pengajuan->ormawa->nama_ormawa ?? '-' }} | {{ ucfirst($b->kategori) }}
           | {{ $b->waktu_pelaksanaan->translatedFormat('d M Y, H:i') }} WIB</p>
        @include('partials.lampiran', ['lampiran' => $b->pengajuan->lampiran->where('tipe_file', 'poster')->take(1)])
    </article>
@empty
    <p>Belum ada berita {{ $label }} yang tayang.</p>
@endforelse
{{ $berita->links('paginasi') }}

<h2>Status pengajuan saya</h2>
<table>
    <thead><tr><th>Nama kegiatan</th><th>{{ $label }}</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($pengajuan as $p)
        <tr>
            <td>{{ $p->judul }}</td>
            <td>{{ $p->ormawa->nama_ormawa ?? '-' }}</td>
            <td>{{ $p->waktu_pelaksanaan->format('d-m-Y H:i') }}</td>
            <td>@include('partials.status', ['status' => $p->status])</td>
            <td><a href="{{ route('pengajuan.lihat', $p) }}">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="5">Belum ada pengajuan.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $pengajuan->links('paginasi') }}
@endsection
