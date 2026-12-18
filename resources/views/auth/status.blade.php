@extends('layouts.app')
@section('judul', 'Akun Saya')
@section('isi')
<h1>Akun Saya</h1>
<dl>
    <dt>Nama</dt><dd>{{ $user->nama }}</dd>
    <dt>Email</dt><dd>{{ $user->email }}</dd>
    <dt>Peran</dt><dd>User (mahasiswa)</dd>
    <dt>Verifikasi email</dt><dd>{{ $user->hasVerifiedEmail() ? 'sudah terverifikasi' : 'belum terverifikasi' }}</dd>
</dl>

@unless ($user->hasVerifiedEmail())
    <p>Fitur dashboard baru terbuka setelah email diverifikasi.</p>
    <form method="POST" action="{{ route('verifikasi.kirim') }}">@csrf
        <button type="submit">Kirim ulang tautan verifikasi email</button>
    </form>
@endunless
@endsection
