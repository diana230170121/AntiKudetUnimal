@extends('layouts.app')
@section('judul', 'Daftar')
@section('isi')
<h1>Daftar akun mahasiswa</h1>
<p>Pendaftaran hanya untuk email <strong>{{ $domain }}</strong>. Setelah mendaftar, klik tautan verifikasi
   yang kami kirim ke email tersebut. Akun yang tidak diverifikasi akan dihapus otomatis
   dalam {{ config('antikudet.batas_verifikasi_jam') }} jam.</p>

<form method="POST" action="{{ route('daftar.proses') }}">
    @csrf
    <label>Nama <input name="nama" value="{{ old('nama') }}" required maxlength="100"></label>
    <label>Email kampus <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@mhs.unimal.ac.id" autocomplete="username"></label>
    <label>Password (min. 8 karakter) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label>Ulangi password <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
    <button type="submit">Daftar</button>
</form>
<p>Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
@endsection
