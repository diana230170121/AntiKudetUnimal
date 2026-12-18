@extends('layouts.admin')
@section('judul', 'Lihat Pengajuan')
@section('isi')
<h1>Pengajuan dari User</h1>
<p>
    Status:
    @foreach (['diproses' => 'Diproses', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $v)
        <a href="{{ route('admin.pengajuan', array_filter(['status' => $k, 'jenis' => request('jenis')])) }}">{{ $status === $k ? '['.$v.']' : $v }}</a>
    @endforeach
    | Jenis:
    <a href="{{ route('admin.pengajuan', ['status' => $status]) }}">Semua</a>
    @foreach (['UKM', 'Himpunan', 'BEM'] as $j)
        <a href="{{ route('admin.pengajuan', ['status' => $status, 'jenis' => $j]) }}">{{ request('jenis') === $j ? '['.$j.']' : $j }}</a>
    @endforeach
</p>

<table>
    <thead><tr><th>Nama kegiatan</th><th>Ormawa</th><th>Pengaju</th><th>Waktu acara</th><th>Diajukan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($pengajuan as $p)
        <tr>
            <td>{{ $p->judul }}</td>
            <td>{{ $p->ormawa->nama_ormawa ?? '-' }} <small>({{ $p->ormawa->jenis ?? '' }})</small></td>
            <td>{{ $p->user->nama ?? '-' }}</td>
            <td>{{ $p->waktu_pelaksanaan->format('d-m-Y H:i') }}</td>
            <td>{{ $p->diajukan_pada->format('d-m-Y H:i') }}</td>
            <td>@include('partials.status', ['status' => $p->status])</td>
            <td><a class="button" href="{{ route('admin.pengajuan.lihat', $p) }}">Lihat &amp; tinjau</a></td>
        </tr>
    @empty
        <tr><td colspan="7">Tidak ada data untuk filter ini.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $pengajuan->links('paginasi') }}
@endsection
