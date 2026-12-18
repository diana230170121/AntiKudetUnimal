<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f4c81">

    <title>@yield('judul', 'Admin') - AntiKudetUnimal</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin">

<header class="admin-header">
    <div class="admin-header-inner">

        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="admin-brand-icon">AU</span>
            <span class="admin-brand-text">
                <strong>AntiKudetUnimal</strong>
                <small>Panel Administrasi</small>
            </span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span>▦</span> Ringkasan
            </a>

            <a href="{{ route('admin.pengajuan') }}"
               class="admin-nav-link {{ request()->routeIs('admin.pengajuan') ? 'active' : '' }}">
                <span>▤</span> Pengajuan
            </a>

            <a href="{{ route('admin.berita') }}"
               class="admin-nav-link {{ request()->routeIs('admin.berita') ? 'active' : '' }}">
                <span>▣</span> Berita
            </a>

            <a href="{{ route('berita.daftar') }}"
               class="admin-nav-link">
                <span>↗</span> Lihat Situs
            </a>
        </nav>

        <div class="admin-account">
            <div class="admin-account-info">
                <span class="admin-avatar">A</span>
                <span class="admin-account-text">
                    <strong>
                        {{ request()->attributes->get('admin')?->username ?? 'Admin' }}
                    </strong>
                    <small>Administrator</small>
                </span>
            </div>

            <form method="POST"
                  action="{{ route('admin.logout') }}"
                  class="admin-logout-form">
                @csrf
                <button type="submit" class="admin-logout-button">
                    Logout <span>↗</span>
                </button>
            </form>
        </div>

    </div>
</header>

<main class="admin-main">

    <div class="admin-page-heading">
        <div>
            <span class="admin-eyebrow">ADMINISTRATOR</span>
            <h1>@yield('judul', 'Dashboard Admin')</h1>
            <p>Kelola informasi dan kegiatan kampus Universitas Malikussaleh.</p>
        </div>

        <a href="{{ route('berita.daftar') }}" class="admin-site-button">
            <span>↗</span> Lihat Halaman Depan
        </a>
    </div>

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

    <div class="admin-content">
        @yield('isi')
    </div>

    <footer class="admin-footer">
        <span>AntiKudetUnimal</span>
        <span>Satu Platform untuk semua Informasi Internal Unimal</span>
    </footer>

</main>

</body>
</html>