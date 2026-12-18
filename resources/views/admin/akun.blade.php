@extends('layouts.app')
@section('judul', 'Verifikasi Akun Ormawa')
@section('isi')
<h1>Verifikasi Akun Ormawa</h1>
<p>
    <a href="{{ route('admin.akun', ['status' => 'menunggu']) }}">Menunggu</a> |
    <a href="{{ route('admin.akun', ['status' => 'aktif']) }}">Aktif</a> |
    <a href="{{ route('admin.akun', ['status' => 'ditolak']) }}">Ditolak</a>
    (menampilkan: {{ $status }})
</p>

@forelse ($akun as $u)
    <div>
        <strong>{{ $u->nama }}</strong> - {{ $u->email }} - {{ $u->ormawa->nama_ormawa ?? '-' }}
        - daftar {{ $u->created_at->format('d-m-Y') }}
        - email {{ $u->hasVerifiedEmail() ? 'terverifikasi' : 'belum terverifikasi' }}
        @if ($u->getRawOriginal('bukti_path'))
            - <a href="{{ route('admin.akun.bukti', $u) }}" target="_blank">Lihat bukti</a>
        @else
            - tanpa bukti
        @endif

        @if ($u->status_akun === 'menunggu')
            <form method="POST" action="{{ route('admin.akun.setujui', $u) }}">
                @csrf
                <input name="catatan_verifikasi" placeholder="Catatan (opsional)">
                <button type="submit">Setujui</button>
            </form>
            <form method="POST" action="{{ route('admin.akun.tolak', $u) }}">
                @csrf
                <input name="catatan_verifikasi" placeholder="Alasan penolakan (wajib)" required>
                <button type="submit">Tolak</button>
            </form>
        @endif
    </div>
@empty
    <p>Tidak ada akun.</p>
@endforelse
{{ $akun->links('pagination::default') }}
@endsection
