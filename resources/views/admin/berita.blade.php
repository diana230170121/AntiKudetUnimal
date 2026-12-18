@extends('layouts.admin')
@section('judul', 'Berita')
@section('isi')
<h1>Berita</h1>
<p>
    <a href="{{ route('admin.berita') }}">Semua</a> |
    <a href="{{ route('admin.berita', ['status' => 'tayang']) }}">Tayang</a> |
    <a href="{{ route('admin.berita', ['status' => 'arsip']) }}">Arsip</a>
</p>
<p><small>Berita otomatis diarsipkan ketika tanggal dan jam acaranya sudah lewat.</small></p>

<table>
    <thead><tr><th>Judul</th><th>Ormawa</th><th>Waktu acara</th><th>Status</th><th>Views</th><th></th></tr></thead>
    <tbody>
    @forelse ($berita as $b)
        <tr>
            <td><a href="{{ route('admin.berita.lihat', $b) }}">{{ $b->judul }}</a></td>
            <td>{{ $b->pengajuan->ormawa->nama_ormawa ?? '-' }}</td>
            <td>{{ $b->waktu_pelaksanaan->format('d-m-Y H:i') }}</td>
            <td>{{ $b->status }}</td>
            <td>{{ $b->jumlah_views }}</td>
            <td>
                @if ($b->status === 'tayang')
                    <form method="POST" action="{{ route('admin.berita.arsipkan', $b) }}">@csrf<button type="submit">Arsipkan</button></form>
                @else
                    <form method="POST" action="{{ route('admin.berita.tayangkan', $b) }}">@csrf<button type="submit">Tayangkan lagi</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada berita.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $berita->links('paginasi') }}
@endsection
