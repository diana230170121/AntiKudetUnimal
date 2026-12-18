@extends('layouts.admin')
@section('judul', 'Ringkasan')
@section('isi')
<h1>Ringkasan</h1>
<div class="kartu-grid">
    <section class="kartu"><h2>Menunggu review</h2><p class="angka">{{ $pengajuan['diproses'] ?? 0 }}</p><a href="{{ route('admin.pengajuan', ['status' => 'diproses']) }}">Tinjau pengajuan &rarr;</a></section>
    <section class="kartu"><h2>Pengajuan diterima</h2><p class="angka">{{ $pengajuan['diterima'] ?? 0 }}</p><a href="{{ route('admin.pengajuan', ['status' => 'diterima']) }}">Lihat yang diterima &rarr;</a></section>
    <section class="kartu"><h2>Pengajuan ditolak</h2><p class="angka">{{ $pengajuan['ditolak'] ?? 0 }}</p><a href="{{ route('admin.pengajuan', ['status' => 'ditolak']) }}">Lihat yang ditolak &rarr;</a></section>
    <section class="kartu"><h2>Berita tayang</h2><p class="angka">{{ $berita['tayang'] ?? 0 }}</p><a href="{{ route('admin.berita', ['status' => 'tayang']) }}">Kelola berita tayang &rarr;</a></section>
    <section class="kartu"><h2>Berita diarsipkan</h2><p class="angka">{{ $berita['arsip'] ?? 0 }}</p><a href="{{ route('admin.berita', ['status' => 'arsip']) }}">Lihat arsip &rarr;</a></section>
    <section class="kartu"><h2>Mahasiswa terverifikasi</h2><p class="angka">{{ $totalUser }}</p><span>Total views: {{ $totalViews }} · 7 hari: {{ $views7Hari }}</span></section>
</div>

<h2>Berita terpopuler</h2>
<ol>
    @forelse ($terpopuler as $b)
        <li><a href="{{ route('admin.berita.lihat', $b) }}">{{ $b->judul }}</a> ({{ $b->jumlah_views }} views, {{ $b->status }})</li>
    @empty
        <li>Belum ada data.</li>
    @endforelse
</ol>
@endsection
