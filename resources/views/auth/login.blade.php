@extends('layouts.app')
@section('judul', 'Login')
@section('isi')
<h1>Login</h1>
<p>Mahasiswa: isi email <strong>@unimal.ac.id</strong> atau <strong>@mhs.unimal.ac.id</strong>.
   Admin: isi <strong>username</strong>. Pengunjung biasa tidak perlu login untuk membaca berita.</p>

<form method="POST" action="{{ route('login.proses') }}">
    @csrf
    <label>Email kampus atau username admin <input type="text" name="identitas" value="{{ old('identitas') }}" required autocomplete="username"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <p><small>Mahasiswa tetap login otomatis di perangkat ini sampai menekan Logout.</small></p>
    <button type="submit">Login</button>
</form>

@if (session('tampilkan_kirim_ulang'))
    <form method="POST" action="{{ route('verifikasi.kirim') }}">
        @csrf
        <input type="hidden" name="email" value="{{ old('identitas') }}">
        <button type="submit">Kirim ulang tautan verifikasi</button>
    </form>
@endif

<p>Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>
@endsection
