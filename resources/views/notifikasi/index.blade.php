@extends('layouts.app')
@section('judul', 'Notifikasi')
@section('isi')
<h1>Notifikasi</h1>
<p>Belum dibaca: {{ $belumDibaca }}</p>
<form method="POST" action="{{ route('notifikasi.bacasemua') }}">@csrf<button type="submit">Tandai semua dibaca</button></form>

@forelse ($notifikasi as $n)
    <div @class(['notif', 'belum' => !$n->sudah_dibaca])>
        <strong>{{ str_replace('_', ' ', $n->tipe) }}</strong>
        {{ $n->pesan }}
        @if ($n->berita && $n->berita->status === 'tayang' && $n->berita->waktu_pelaksanaan->isFuture())
            <a href="{{ route('berita.lihat', $n->berita) }}">Buka berita</a>
        @elseif ($n->pengajuan)
            <a href="{{ route('pengajuan.lihat', $n->pengajuan) }}">Lihat pengajuan</a>
        @endif
        <small>{{ $n->dikirim_pada->diffForHumans() }}</small>
        @unless ($n->sudah_dibaca)
            <form method="POST" action="{{ route('notifikasi.baca', $n) }}" style="display:inline">@csrf<button type="submit">Tandai dibaca</button></form>
        @endunless
    </div>
@empty
    <p>Belum ada notifikasi.</p>
@endforelse

{{ $notifikasi->links('paginasi') }}
@endsection
