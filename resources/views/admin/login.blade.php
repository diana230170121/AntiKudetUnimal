<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - AntiKudetUnimal</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin">
<main>
    <h1>Login Admin</h1>
    <p>Khusus pengelola. Mahasiswa login lewat <a href="{{ route('login') }}">halaman login mahasiswa</a>.</p>

    @if (session('sukses'))<p role="status" class="info sukses">{{ session('sukses') }}</p>@endif
    @if ($errors->any())
        <ul role="alert" class="info galat">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif

    <form method="POST" action="{{ route('admin.login.proses') }}">
        @csrf
        <label>Username <input type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <button type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
