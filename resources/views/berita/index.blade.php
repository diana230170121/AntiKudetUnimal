@extends('layouts.app')
@section('judul', 'Berita Acara Kampus')
@section('isi')
<section class="viewer-hero" aria-labelledby="judul-berita">
    <div class="viewer-hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> INFORMASI KAMPUS TERKINI</span>
        <h1 id="judul-berita">Berita Acara Kampus</h1>
        <p>Temukan kegiatan UKM, Himpunan, dan BEM Universitas Malikussaleh dalam satu tempat.</p>
        <div class="hero-note"><span aria-hidden="true">▰</span> Informasi resmi kegiatan mahasiswa, mudah ditemukan dan selalu terarah.</div>
    </div>
    <div class="viewer-hero-mark" aria-hidden="true">
        <div class="hero-mark-circle"><span>AU</span></div>
        <strong>AntiKudetUnimal</strong>
        <small>Satu platform informasi kampus</small>
    </div>
</section>

<section class="viewer-tools" aria-label="Pencarian dan filter berita">
    <div class="tools-heading">
        <div><span class="section-kicker">JELAJAHI</span><h2>Temukan kegiatan</h2></div>
        <p>Pakai pencarian atau filter untuk menemukan acara yang kamu cari.</p>
    </div>
    <form method="GET" action="{{ route('berita.daftar') }}" class="viewer-filter-form">
        <label class="search-field"><span class="sr-only">Cari berita</span><span class="field-icon" aria-hidden="true">⌕</span><input name="q" value="{{ request('q') }}" placeholder="Cari nama kegiatan atau kata kunci..."></label>
        <label><span class="sr-only">Jenis organisasi</span><select name="jenis" id="filter-jenis">
            <option value="">Semua organisasi</option>
            <option value="UKM" @selected(request('jenis') === 'UKM')>UKM</option>
            <option value="Himpunan" @selected(request('jenis') === 'Himpunan')>Himpunan</option>
            <option value="BEM" @selected(request('jenis') === 'BEM')>BEM</option>
        </select></label>
        <label><span class="sr-only">Jenis kegiatan</span><select name="kategori">
            <option value="">Semua jenis kegiatan</option>
            <option value="formal" @selected(request('kategori') === 'formal')>Formal</option>
            <option value="nonformal" @selected(request('kategori') === 'nonformal')>Nonformal</option>
        </select></label>
        <label><span class="sr-only">Organisasi penyelenggara</span><select name="ormawa_id" id="filter-ormawa">
            <option value="">{{ request('jenis') ? 'Semua ' . request('jenis') : 'Semua ormawa' }}</option>
            @foreach ($ormawa as $jenis => $daftar)
                @if (!request('jenis') || request('jenis') === $jenis)
                    <optgroup label="{{ $jenis }}">
                        @foreach ($daftar as $o)
                            <option value="{{ $o->ormawa_id }}" @selected(request('ormawa_id') == $o->ormawa_id)>{{ $o->nama_ormawa }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select></label>
        <label class="sort-field"><span class="sort-label">Urutkan</span><select name="urut">
            <option value="terdekat" @selected(request('urut', 'terdekat') === 'terdekat')>Jadwal terdekat</option>
            <option value="terbaru" @selected(request('urut') === 'terbaru')>Terbaru dipublikasikan</option>
            <option value="terpopuler" @selected(request('urut') === 'terpopuler')>Terpopuler</option>
        </select></label>
        <button type="submit" class="viewer-search-button"><span aria-hidden="true">⌕</span> Cari berita</button>
        @if(request()->hasAny(['q','jenis','kategori','ormawa_id','urut']) && (request('q') || request('jenis') || request('kategori') || request('ormawa_id') || request('urut') !== null))
            <a class="reset-filter" href="{{ route('berita.daftar') }}">Reset filter</a>
        @endif
    </form>
    <div class="quick-filters" aria-label="Filter cepat organisasi">
        <span>Organisasi:</span>
        <a class="quick-chip {{ !request('jenis') ? 'is-active' : '' }}" href="{{ route('berita.daftar', array_filter(request()->except(['jenis','ormawa_id','page']), fn($v) => $v !== '')) }}">Semua</a>
        @foreach(['UKM','Himpunan','BEM'] as $jenisCepat)
            <a class="quick-chip {{ request('jenis') === $jenisCepat ? 'is-active' : '' }}" href="{{ route('berita.daftar', array_merge(request()->except(['jenis','ormawa_id','page']), ['jenis' => $jenisCepat])) }}">{{ $jenisCepat }}</a>
        @endforeach
        <span class="result-count">{{ $berita->total() }} berita ditemukan</span>
    </div>
</section>

<div class="listing-heading">
    <div><span class="section-kicker">AGENDA MAHASISWA</span><h2>Berita &amp; kegiatan mendatang</h2></div>
    <span class="listing-count">Halaman {{ $berita->currentPage() }} dari {{ max(1, $berita->lastPage()) }}</span>
</div>

<div class="viewer-news-grid">
@forelse ($berita as $b)
    @php
        $poster = $b->pengajuan?->lampiran?->firstWhere('tipe_file', 'poster');
        $organisasi = $b->pengajuan->ormawa->nama_ormawa ?? 'Organisasi kampus';
        $jenisOrganisasi = $b->pengajuan->ormawa->jenis ?? 'Kegiatan';
    @endphp
    <article class="viewer-news-card">
        <a class="news-poster" href="{{ route('berita.lihat', $b) }}" aria-label="Lihat berita {{ $b->judul }}">
            @if ($poster)
                <img src="{{ $poster->url }}" alt="Poster {{ $b->judul }}" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                <div class="poster-fallback" hidden><span aria-hidden="true">▤</span><strong>Poster kegiatan</strong><small>Pratinjau poster tidak tersedia</small></div>
            @else
                <div class="poster-fallback"><span aria-hidden="true">▤</span><strong>Poster kegiatan</strong><small>{{ $jenisOrganisasi }} · AntiKudetUnimal</small></div>
            @endif
            <span class="poster-label">{{ $jenisOrganisasi }}</span>
        </a>
        <div class="news-card-body">
            <div class="news-meta-top"><span class="category-pill">{{ ucfirst($b->kategori) }}</span><span class="views-meta"><span aria-hidden="true">◉</span> {{ number_format($b->jumlah_views) }} views</span></div>
            <h3><a href="{{ route('berita.lihat', $b) }}">{{ $b->judul }}</a></h3>
            <p class="organization-name"><span aria-hidden="true">▦</span> {{ $organisasi }}</p>
            <p class="event-meta"><span aria-hidden="true">▣</span><span>{{ $b->waktu_pelaksanaan->translatedFormat('d M Y') }}<br><strong>{{ $b->waktu_pelaksanaan->format('H:i') }} WIB</strong></span></p>
            @if ($b->pengajuan?->lokasi)
                <p class="event-location"><span aria-hidden="true">⌖</span> {{ $b->pengajuan->lokasi }}</p>
            @endif
            <div class="news-card-footer"><span class="upcoming-label"><span></span> Akan datang</span><a class="detail-button" href="{{ route('berita.lihat', $b) }}">Lihat detail <span aria-hidden="true">→</span></a></div>
        </div>
    </article>
@empty
    <div class="viewer-empty-state">
        <div class="empty-icon" aria-hidden="true">▤</div>
        <h3>Belum ada berita yang cocok</h3>
        <p>Belum ada berita yang tayang untuk filter ini. Coba kata kunci lain atau tampilkan semua organisasi.</p>
        <a class="detail-button" href="{{ route('berita.daftar') }}">Tampilkan semua berita</a>
    </div>
@endforelse
</div>

<div class="viewer-pagination">{{ $berita->onEachSide(1)->links('paginasi') }}</div>

<script>
(function () {
    const jenis = document.getElementById('filter-jenis');
    const ormawa = document.getElementById('filter-ormawa');
    if (!jenis || !ormawa) return;
    const data = @json($ormawa->map(fn ($daftar) => $daftar->map(fn ($o) => ['id' => $o->ormawa_id, 'nama' => $o->nama_ormawa])->values()));
    function option(text, value, selected) {
        const item = document.createElement('option');
        item.value = value; item.textContent = text; item.selected = Boolean(selected);
        return item;
    }
    jenis.addEventListener('change', function () {
        const selectedBefore = ormawa.value;
        const chosen = jenis.value;
        ormawa.replaceChildren(option(chosen ? 'Semua ' + chosen : 'Semua ormawa', '', !selectedBefore));
        Object.keys(data).forEach(function (group) {
            if (chosen && chosen !== group) return;
            let target = ormawa;
            if (!chosen) {
                target = document.createElement('optgroup'); target.label = group; ormawa.appendChild(target);
            }
            data[group].forEach(function (item) {
                target.appendChild(option(item.nama, item.id, String(item.id) === selectedBefore));
            });
        });
    });
})();
</script>
@endsection
