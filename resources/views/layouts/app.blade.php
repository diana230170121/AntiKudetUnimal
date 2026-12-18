<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f4c81">

    <title>@yield('judul', 'AntiKudetUnimal')</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

<header class="site-header">
    <div class="header-inner">

        <a href="{{ route('berita.daftar') }}" class="brand">
            <span class="brand-logo-wrap">
                <img
                    src="{{ asset('images/logo-unimal.png') }}"
                    alt="Logo Universitas Malikussaleh"
                    class="brand-logo"
                >
            </span>

            <span class="brand-text">
                <strong>AntiKudetUnimal</strong>
                <small>Satu Platform untuk semua Informasi Internal Unimal</small>
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">

            <a href="{{ route('berita.daftar') }}" class="nav-link">
                Berita
            </a>

            @auth
                <a href="{{ route('dashboard') }}" class="nav-link">
                    Dashboard
                </a>

                <a href="{{ route('pengajuan.saya') }}" class="nav-link">
                    Status Pengajuan
                </a>

                @php
                    $jumlahBeritaBelumDibaca = \App\Models\Notifikasi::where(
                        'user_id',
                        auth()->user()->user_id
                    )
                    ->where('tipe', 'baru')
                    ->where('sudah_dibaca', false)
                    ->count();
                @endphp

                <a
                    href="{{ route('notifikasi.daftar') }}"
                    class="nav-notifikasi"
                    aria-label="Notifikasi, {{ $jumlahBeritaBelumDibaca }} belum dibaca"
                    title="Notifikasi"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="24"
                        height="24"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>

                    @if ($jumlahBeritaBelumDibaca > 0)
                        <span class="badge-notifikasi">
                            {{ $jumlahBeritaBelumDibaca > 99
                                ? '99+'
                                : $jumlahBeritaBelumDibaca }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('akun.status') }}" class="nav-link">
                    {{ auth()->user()->nama }}
                </a>

                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="logout-form"
                >
                    @csrf
                    <button type="submit" class="nav-logout">
                        Logout
                    </button>
                </form>

            @else
                <a href="{{ route('login') }}" class="nav-link">
                    Login
                </a>

                <a href="{{ route('daftar') }}" class="nav-daftar">
                    Daftar
                </a>
            @endauth

        </nav>
    </div>
</header>

<main>
    @if (session('sukses'))
        <p role="status" class="info sukses">
            {{ session('sukses') }}
        </p>
    @endif

    @if (session('galat'))
        <p role="alert" class="info galat">
            {{ session('galat') }}
        </p>
    @endif

    @if ($errors->any())
        <ul role="alert" class="info galat">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    @endif

    @auth
        @include('partials.push')
    @endauth

    @yield('isi')
</main>

<script src="{{ asset('js/push.js') }}" defer></script>

</body>
</html>