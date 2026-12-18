@extends('layouts.app')
@section('judul', 'Status Pengajuan')
@section('isi')
<h1>Status Pengajuan Saya</h1>
<p>
    <a href="{{ route('pengajuan.saya') }}">Semua</a> |
    <a href="{{ route('pengajuan.saya', ['status' => 'diproses']) }}">Diproses</a> |
    <a href="{{ route('pengajuan.saya', ['status' => 'diterima']) }}">Diterima</a> |
    <a href="{{ route('pengajuan.saya', ['status' => 'ditolak']) }}">Ditolak</a>
</p>
<p><small>Diterima = sudah disetujui admin dan langsung tayang. Ditolak = tidak ditayangkan.</small></p>

<table>
    <thead><tr><th>Nama kegiatan</th><th>Ormawa</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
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
