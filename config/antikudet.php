<?php

return [

    /*
    | Domain email yang BOLEH mendaftar sebagai user (mahasiswa/civitas).
    | Dicocokkan PERSIS dengan bagian setelah "@", jadi "x@mhs.unimal.ac.id.palsu.com" ditolak.
    */
    'domain_email' => ['unimal.ac.id', 'mhs.unimal.ac.id'],

    /*
    | Akun yang belum verifikasi email dihapus otomatis setelah sekian jam
    | (supaya pendaftaran dengan email asal-asalan tidak menumpuk).
    */
    'batas_verifikasi_jam' => 48,

    /*
    | HANYA UNTUK DEVELOPMENT: jika true DAN APP_ENV=local, akun mahasiswa langsung dianggap
    | terverifikasi (tanpa email). Di produksi (APP_ENV selain local) pengaturan ini diabaikan.
    */
    'auto_verifikasi' => (bool) env('AUTO_VERIFIKASI_EMAIL', false),

    /*
    | Pengingat acara: kirim notifikasi pada H-n berikut (0 = hari-H).
    | Default setiap hari selama 7 hari terakhir, supaya user yang tidak membuka web
    | beberapa hari tetap menerima notifikasi (lewat Web Push).
    */
    'pengingat_hari' => [7, 6, 5, 4, 3, 2, 1, 0],

    /*
    | Akses panel admin: login dengan USERNAME + PASSWORD di /admin/login.
    | Akun admin dibuat lewat  php artisan db:seed  (memakai ADMIN_USERNAME / ADMIN_PASSWORD di .env)
    | atau lewat  php artisan admin:buat  (juga untuk ganti password / tambah admin).
    |
    | Pagar tambahan (opsional) :
    |   ADMIN_IP_DIIZINKAN -> daftar IP dipisah koma, mis. "127.0.0.1,10.0.0.5".
    |                         Jika diisi, halaman login admin hanya terbuka dari IP itu.
    */
    'admin_username' => env('ADMIN_USERNAME', 'admin'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP_DIIZINKAN', ''))))),

    /* Web Push (VAPID). Buat kuncinya dengan: php artisan push:vapid */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@unimal.ac.id'),
        'public' => env('VAPID_PUBLIC_KEY'),
        'private' => env('VAPID_PRIVATE_KEY'),
    ],

    /* Daftar ormawa (dipakai OrmawaSeeder). Urutan = urutan di dropdown. */
    'ormawa' => [
        'UKM' => [
            'Kelompok Studi Mahasiswa Creative Minority (KSMCM)',
            'Pramuka Racana Meurah Giri Ratu Nur Ilah',
            'Seni dan Budaya',
            'Forum Mahasiswa Bidikmisi / KIP Kuliah',
            'Futsal',
            'Keluarga Silat Nasional Perisai Diri',
            'Taekwondo Club',
            "Pengembangan Tilawatil Qur'an (PTQ)",
            'Basket',
            'Turtle Diving Club (TDC)',
            'Pecinta Alam (UMPAL)',
            'PMI - KSR Unit 04',
            'Search And Rescue (SAR)',
            'Komando Resimen Mahasiswa Mahadasa (MENWA)',
            'Karate-Do',
            'Lembaga Dakwah Kampus Al-Kautsar',
            'Pencak Silat Bela Diri Tangan Kosong Merpati Putih',
            'Sains, Riset dan Robotika (SRR)',
            'Badminton',
            'Pengurus Muaythai',
            'Pengurus Unit Kegiatan Mahasiswa Bola Voli',
            'Linguaverse',
        ],
        'Himpunan' => [
            'Perencanaan Wilayah dan Kota (PWK)', 'Sistem Informasi', 'Teknik Arsitektur', 'Teknik Elektro',
            'Teknik Industri', 'Teknik Informatika', 'Teknik Kimia', 'Teknik Lingkungan', 'Teknik Logistik',
            'Teknik Material', 'Teknik Mesin', 'Teknik Sipil', 'Akuntansi', 'Ekonomi Pembangunan',
            'Ekonomi Syariah (Islam)', 'Kewirausahaan', 'Manajemen', 'Administrasi Bisnis', 'Administrasi Publik',
            'Antropologi', 'Ilmu Komunikasi', 'Ilmu Politik', 'Sosiologi', 'Agribisnis', 'Agroekoteknologi',
            'Akuakultur (Budidaya Perairan)', 'Bioteknologi', 'Ilmu Kelautan', 'Pendidikan Bahasa Indonesia',
            'Pendidikan Fisika', 'Pendidikan IPA', 'Pendidikan Kimia', 'Pendidikan Matematika',
            'Pendidikan Vokasional Rekayasa Elektro', 'Pendidikan Vokasional Teknik Mesin', 'Pendidikan Dokter',
            'Psikologi', 'Ilmu Hukum',
        ],
        'BEM' => [
            'BEM Universitas', 'BEM FT', 'BEM FK', 'BEM FKIP', 'BEM FP', 'BEM FEB', 'BEM FISIP', 'BEM FH',
        ],
    ],

    /* Label & slug untuk menu dashboard user. */
    'jenis' => [
        'ukm'      => ['kode' => 'UKM',      'label' => 'Unit Kegiatan Mahasiswa'],
        'himpunan' => ['kode' => 'Himpunan', 'label' => 'Himpunan'],
        'bem'      => ['kode' => 'BEM',      'label' => 'BEM'],
    ],
];
