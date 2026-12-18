@extends('layouts.app')
@section('judul', 'Dashboard')
@section('isi')
<h1>Dashboard</h1>
<p>Halo, {{ auth()->user()->nama }}. Pilih bagian organisasi Anda.</p>

<div class="kartu-grid">
@foreach ($bagian as $b)
    <section class="kartu">
        <h2><a href="{{ route('dashboard.bagian', $b['slug']) }}">{{ $b['label'] }}</a></h2>
        <p>{{ $b['berita'] }} berita sedang tayang</p>
        <p>Pengajuan saya:
            Diproses {{ $b['status']['diproses'] ?? 0 }} |
            Diterima {{ $b['status']['diterima'] ?? 0 }} |
            Ditolak {{ $b['status']['ditolak'] ?? 0 }}</p>
        <p>
            <a href="{{ route('dashboard.bagian', $b['slug']) }}">Berita &amp; status</a> |
            <a href="{{ route('pengajuan.pilih', $b['slug']) }}">Ajukan berita</a>
        </p>
    </section>
@endforeach
</div>

<p><a href="{{ route('pengajuan.saya') }}">Lihat semua status pengajuan saya</a></p>
@endsection
