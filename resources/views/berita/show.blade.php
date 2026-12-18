@extends($pratinjau ? 'layouts.admin' : 'layouts.app')
@section('judul', $berita->judul)
@section('isi')
@if ($pratinjau)<p class="info">Pratinjau admin (tidak menambah views).</p>@endif
<h1>{{ $berita->judul }}</h1>
<p>
    {{ $berita->pengajuan->ormawa->nama_ormawa ?? '-' }} | {{ ucfirst($berita->kategori) }} |
    Waktu: {{ $berita->waktu_pelaksanaan->translatedFormat('d M Y, H:i') }} WIB |
    Lokasi: {{ $berita->pengajuan->lokasi }} | {{ $berita->jumlah_views }} views
    @if ($berita->status === 'arsip') | <strong>ARSIP</strong>@endif
</p>

@include('partials.lampiran', ['lampiran' => $berita->pengajuan->lampiran])

<div>{!! nl2br(e($berita->isi)) !!}</div>
<p>Dipublikasikan oleh {{ $berita->penulis->nama ?? 'Admin' }}</p>

<p>{{ $berita->jumlah_like }} suka | {{ $berita->jumlah_share }} dibagikan</p>

@if (!$pratinjau)
    @auth
        <form method="POST" action="{{ route('berita.like', $berita) }}" style="display:inline">@csrf<button type="submit">Suka / batal suka</button></form>
        <form method="POST" action="{{ route('berita.share', $berita) }}" style="display:inline">@csrf<button type="submit">Bagikan</button></form>

        <h2>Komentar</h2>
        <form method="POST" action="{{ route('berita.komentar', $berita) }}">
            @csrf
            <textarea name="isi_komentar" rows="3" required>{{ old('isi_komentar') }}</textarea>
            <button type="submit">Kirim komentar</button>
        </form>
    @else
        <p>Pengunjung bisa membaca berita tanpa login. Mau menyukai atau berkomentar?
           <a href="{{ route('login') }}">Login</a> dengan email kampus.</p>
    @endauth
@endif

@foreach ($komentar as $k)
    <div><strong>{{ $k->user->nama ?? '-' }}</strong> ({{ $k->created_at->format('d-m-Y H:i') }})<p>{{ $k->isi_komentar }}</p></div>
@endforeach
@endsection
