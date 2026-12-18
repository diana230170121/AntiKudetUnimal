<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Lampiran;
use App\Models\Notifikasi;
use App\Models\Ormawa;
use App\Models\PengajuanAcara;
use App\Models\PushLangganan;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AntiKudetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function mahasiswa(string $email = 'budi@mhs.unimal.ac.id'): User
    {
        $u = new User();
        $u->nama = 'Budi';
        $u->email = $email;
        $u->password = 'rahasia123';
        $u->role = 'user';
        $u->email_verified_at = now();
        $u->save();
        return $u;
    }

    private function berita(string $judul, $waktu, string $ormawa = 'Badminton', string $status = 'tayang'): Berita
    {
        $user = $this->mahasiswa('pengaju' . uniqid() . '@mhs.unimal.ac.id');
        $p = PengajuanAcara::create([
            'user_id' => $user->user_id, 'ormawa_id' => Ormawa::where('nama_ormawa', $ormawa)->value('ormawa_id'),
            'judul' => $judul, 'kategori' => 'formal', 'deskripsi' => 'Deskripsi ' . $judul,
            'waktu_pelaksanaan' => $waktu, 'lokasi' => 'Aula', 'status' => 'diterima',
        ]);
        return Berita::create([
            'pengajuan_id' => $p->pengajuan_id, 'penulis_id' => User::admin()->user_id, 'judul' => $judul,
            'isi' => 'Isi', 'kategori' => 'formal', 'waktu_pelaksanaan' => $waktu, 'status' => $status, 'published_at' => now(),
        ]);
    }

    /* ---------- Data ormawa (#5) ---------- */
    public function test_ormawa_22_ukm_38_himpunan_8_bem_dan_tanpa_dpm(): void
    {
        $this->assertSame(22, Ormawa::where('jenis', 'UKM')->count());
        $this->assertSame(38, Ormawa::where('jenis', 'Himpunan')->count());
        $this->assertSame(8, Ormawa::where('jenis', 'BEM')->count());
        $this->assertSame(0, Ormawa::where('nama_ormawa', 'like', '%DPM%')->orWhere('nama_ormawa', 'like', '%DPH%')->count());
    }

    /* ---------- Email asli (#3, #7) ---------- */
    public function test_daftar_menolak_email_non_kampus_dan_domain_palsu(): void
    {
        foreach (['abc@gmail.com', 'abc@mhs.unimal.ac.id.palsu.com', 'abc@unimal.ac.id.evil.net', 'abc@fakeunimal.ac.id'] as $email) {
            $this->post('/daftar', ['nama' => 'X', 'email' => $email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
                ->assertSessionHasErrors('email');
        }
        $this->assertSame(0, User::where('role', 'user')->count());
    }

    public function test_daftar_email_kampus_lalu_wajib_verifikasi_sebelum_login(): void
    {
        Notification::fake();

        $this->post('/daftar', ['nama' => 'Siti', 'email' => 'Siti@MHS.unimal.ac.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin'])
            ->assertRedirect('/login');

        $user = User::where('email', 'siti@mhs.unimal.ac.id')->firstOrFail();
        $this->assertSame('user', $user->role, 'peran tidak boleh bisa dipilih dari form');
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        // belum verifikasi -> ditolak login
        $this->post('/login', ['email' => 'siti@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertSessionHasErrors('identitas');
        $this->assertGuest();

        // klik tautan verifikasi
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->user_id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect('/login');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post('/login', ['email' => 'siti@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_domain_unimal_ac_id_juga_boleh(): void
    {
        Notification::fake();
        $this->post('/daftar', ['nama' => 'Dosen', 'email' => 'dosen@unimal.ac.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'dosen@unimal.ac.id']);
    }

    public function test_akun_belum_verifikasi_dibersihkan_otomatis(): void
    {
        $lama = new User(); $lama->nama = 'L'; $lama->email = 'lama@mhs.unimal.ac.id'; $lama->password = 'x1234567'; $lama->role = 'user'; $lama->save();
        User::where('user_id', $lama->user_id)->update(['created_at' => now()->subHours(49)]);
        $baru = new User(); $baru->nama = 'B'; $baru->email = 'baru@mhs.unimal.ac.id'; $baru->password = 'x1234567'; $baru->role = 'user'; $baru->save();

        $this->artisan('akun:bersihkan')->assertSuccessful();
        $this->assertDatabaseMissing('users', ['email' => 'lama@mhs.unimal.ac.id']);
        $this->assertDatabaseHas('users', ['email' => 'baru@mhs.unimal.ac.id']);
    }

    /* ---------- Viewer tanpa login (#4, #6) ---------- */
    public function test_viewer_bisa_baca_berita_tanpa_login_tapi_tidak_bisa_masuk_dashboard(): void
    {
        $b = $this->berita('Turnamen Badminton', now()->addDays(3));

        $this->get('/berita')->assertOk()->assertSee('Turnamen Badminton');
        $this->get("/berita/{$b->berita_id}")->assertOk()->assertSee('Turnamen Badminton')->assertSee('tanpa login');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/pengajuan')->assertRedirect('/login');
        $this->get('/notifikasi')->assertRedirect('/login');
        $this->postJson('/push/langganan', [])->assertUnauthorized();
    }

    /* ---------- Filter berita: dropdown ormawa mengikuti jenis ---------- */
    public function test_filter_ormawa_di_berita_mengikuti_jenis(): void
    {
        $bem = \App\Models\Ormawa::where('jenis', 'BEM')->first();
        $ukm = \App\Models\Ormawa::where('jenis', 'UKM')->first();

        // tanpa jenis: semua kelompok muncul
        $this->get('/berita')->assertOk()->assertSee($bem->nama_ormawa, false)->assertSee($ukm->nama_ormawa, false)
            ->assertSee('Semua ormawa');

        // jenis=BEM: hanya BEM
        $r = $this->get('/berita?jenis=BEM')->assertOk();
        $html = $r->getContent();
        $select = substr($html, strpos($html, 'id="filter-ormawa"'));
        $select = substr($select, 0, strpos($select, '</select>'));
        $this->assertStringContainsString(e($bem->nama_ormawa), $select);
        $this->assertStringNotContainsString(e($ukm->nama_ormawa), $select);
        $this->assertStringNotContainsString('label="UKM"', $select);
        $this->assertStringContainsString('Semua BEM', $select);

        // jenis=UKM: hanya UKM
        $html = $this->get('/berita?jenis=UKM')->getContent();
        $select = substr($html, strpos($html, 'id="filter-ormawa"'));
        $select = substr($select, 0, strpos($select, '</select>'));
        $this->assertStringContainsString(e($ukm->nama_ormawa), $select);
        $this->assertStringNotContainsString(e($bem->nama_ormawa), $select);
    }

    /* ---------- Mode lokal tanpa email ---------- */
    public function test_auto_verifikasi_hanya_aktif_di_local_dan_bila_diaktifkan(): void
    {
        $data = ['nama' => 'Dina', 'email' => 'dina@mhs.unimal.ac.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        // saat env diubah ke 'local', Laravel tidak lagi menganggap ini mode tes -> CSRF dimatikan manual
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

        // dimatikan (default): tetap wajib verifikasi
        $this->post('/daftar', $data);
        $this->assertNull(User::where('email', 'dina@mhs.unimal.ac.id')->first()->email_verified_at);

        // dinyalakan tetapi BUKAN local (mis. production): diabaikan
        config(['antikudet.auto_verifikasi' => true]);
        $this->app['env'] = 'production';
        $this->post('/daftar', $data);
        $this->assertNull(User::where('email', 'dina@mhs.unimal.ac.id')->first()->email_verified_at);

        // dinyalakan + local: langsung terverifikasi & bisa login (termasuk akun lama yang belum terverifikasi)
        $this->app['env'] = 'local';
        $this->post('/daftar', $data);
        $this->assertNotNull(User::where('email', 'dina@mhs.unimal.ac.id')->first()->email_verified_at);

        User::where('email', 'dina@mhs.unimal.ac.id')->update(['email_verified_at' => null]);
        $this->post('/login', ['email' => 'dina@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertNotNull(User::where('email', 'dina@mhs.unimal.ac.id')->first()->email_verified_at);
    }

    /* ---------- Login admin: username + password ---------- */
    private function loginAdmin(): void
    {
        // satu halaman login: kolom diisi username (tanpa "@") -> masuk sebagai admin
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1'])->assertRedirect('/admin');
    }

    public function test_panel_admin_wajib_login(): void
    {
        foreach (['/admin', '/admin/pengajuan', '/admin/berita'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/admin/logout')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('username')->assertSee('Password');
        $this->get('/admin/login')->assertRedirect('/login'); // alamat lama diarahkan ke login gabungan
    }

    public function test_login_admin_dengan_username_dan_password(): void
    {
        $this->post('/login', ['identitas' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('identitas');
        $this->post('/login', ['identitas' => 'tidakada', 'password' => 'PasswordAdminTes1'])->assertSessionHasErrors('identitas');
        $this->assertGuest('admin');

        // username tidak peka huruf besar/kecil; setelah login panel terbuka
        $this->post('/login', ['identitas' => ' ADMIN ', 'password' => 'PasswordAdminTes1'])->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->get('/admin')->assertOk()->assertSee('Ringkasan');
        $this->get('/login')->assertRedirect('/admin'); // sudah login -> langsung ke panel

        $this->post('/admin/logout')->assertRedirect('/login');
        $this->assertGuest('admin');
        $this->get('/admin')->assertRedirect('/login');

        // rute lama POST /admin/login tetap berfungsi
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'PasswordAdminTes1'])->assertRedirect('/admin');
    }

    public function test_login_admin_dan_login_mahasiswa_terpisah(): void
    {
        // email admin tidak bisa dipakai untuk login (admin wajib pakai username)
        $this->post('/login', ['identitas' => 'admin@unimal.ac.id', 'password' => 'PasswordAdminTes1'])->assertSessionHasErrors('identitas');
        $this->assertGuest();
        $this->assertGuest('admin');

        // mahasiswa tidak bisa menjadi admin (username berisi email / password mahasiswa)
        $u = $this->mahasiswa('budi@mhs.unimal.ac.id');
        $this->post('/admin/login', ['username' => 'budi@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertGuest('admin');

        // login admin hanya membuat sesi admin, bukan sesi mahasiswa
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1']);
        $this->assertAuthenticated('admin');
        $this->assertGuest('web');
        $this->post('/admin/logout');

        // mahasiswa yang sedang login tetap tidak boleh masuk panel admin
        $this->actingAs($u)->get('/admin')->assertRedirect('/login');
    }

    public function test_login_admin_dibatasi_percobaan_dan_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['identitas' => 'admin', 'password' => 'salah' . $i]);
        }
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1'])->assertStatus(429);
    }

    public function test_admin_bisa_dibatasi_ip(): void
    {
        config(['antikudet.admin_ip' => ['10.9.9.9']]);
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1'])->assertSessionHasErrors('identitas');
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'PasswordAdminTes1'])->assertForbidden();
        $this->assertGuest('admin');

        config(['antikudet.admin_ip' => ['127.0.0.1']]);
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1'])->assertRedirect('/admin');
    }

    public function test_api_admin_login_token_dan_akses(): void
    {
        $this->getJson('/api/admin/statistik')->assertUnauthorized();

        $this->postJson('/api/admin/login', ['username' => 'admin', 'password' => 'salah'])->assertUnauthorized();
        // mahasiswa tidak bisa memakai endpoint login admin
        $this->mahasiswa('budi@mhs.unimal.ac.id');
        $this->postJson('/api/admin/login', ['username' => 'budi@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertUnauthorized();

        $token = $this->postJson('/api/admin/login', ['username' => 'admin', 'password' => 'PasswordAdminTes1'])
            ->assertOk()->json('token');
        $this->assertNotEmpty($token);

        $this->getJson('/api/admin/statistik', ['Authorization' => "Bearer $token"])->assertOk();
        $this->postJson('/api/admin/logout', [], ['Authorization' => "Bearer $token"])->assertOk();
    }

    public function test_token_mahasiswa_ditolak_di_api_admin(): void
    {
        $token = $this->mahasiswa('budi@mhs.unimal.ac.id')->createToken('api')->plainTextToken;
        $this->getJson('/api/admin/statistik', ['Authorization' => "Bearer $token"])->assertForbidden();
    }

    public function test_perintah_admin_buat_membuat_dan_mengganti_password(): void
    {
        $this->artisan('admin:buat', ['username' => 'Panitia', '--password' => 'katasandi-panjang-1'])->assertSuccessful();
        $this->post('/login', ['identitas' => 'panitia', 'password' => 'katasandi-panjang-1'])->assertRedirect('/admin');
        $this->post('/admin/logout');

        $this->artisan('admin:buat', ['username' => 'panitia', '--password' => 'sandi-baru-yang-panjang'])->assertSuccessful();
        $this->post('/login', ['identitas' => 'panitia', 'password' => 'katasandi-panjang-1'])->assertSessionHasErrors('identitas');
        $this->post('/login', ['identitas' => 'panitia', 'password' => 'sandi-baru-yang-panjang'])->assertRedirect('/admin');

        $this->artisan('admin:buat', ['username' => 'x', '--password' => 'katasandi-panjang-1'])->assertFailed();   // username terlalu pendek
        $this->artisan('admin:buat', ['username' => 'orang', '--password' => 'pendek'])->assertFailed();           // password terlalu pendek
        $this->assertSame(1, User::where('username', 'panitia')->count());
    }

    public function test_seeder_admin_tidak_menimpa_password_yang_sudah_ada(): void
    {
        config(['antikudet.admin_password' => '']);   // seperti .env tanpa ADMIN_PASSWORD
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->post('/login', ['identitas' => 'admin', 'password' => 'PasswordAdminTes1'])->assertRedirect('/admin');
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    /* ---------- Alur pengajuan (#7, #8) ---------- */
    public function test_alur_dropdown_pengajuan_setujui_langsung_tayang_dan_notifikasi(): void
    {
        Storage::fake('public');
        $user = $this->mahasiswa();
        $badminton = Ormawa::where('nama_ormawa', 'Badminton')->firstOrFail();

        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Unit Kegiatan Mahasiswa')->assertSee('Himpunan')->assertSee('BEM');
        $this->get('/dashboard/ukm')->assertOk();
        // dropdown berisi 22 UKM
        $this->get('/dashboard/ukm/ajukan')->assertOk()->assertSee('Badminton')->assertSee('Linguaverse')->assertDontSee('BEM FT');
        $this->get('/dashboard/himpunan/ajukan')->assertOk()->assertSee('Teknik Informatika')->assertDontSee('Badminton');
        $this->get('/dashboard/bem/ajukan')->assertOk()->assertSee('BEM Universitas')->assertSee('BEM FH');
        // template terarah ke ormawa yang dipilih; salah jenis -> 404
        $this->get("/dashboard/ukm/ajukan/{$badminton->ormawa_id}")->assertOk()->assertSee('Badminton')->assertSee('Poster kegiatan');
        $this->get("/dashboard/bem/ajukan/{$badminton->ormawa_id}")->assertNotFound();

        $waktu = now()->addDays(10)->format('Y-m-d\TH:i');
        $this->post("/dashboard/ukm/ajukan/{$badminton->ormawa_id}", [
            'kategori' => 'nonformal', 'judul' => 'Latihan Bersama', 'deskripsi' => 'Latihan terbuka',
            'waktu_pelaksanaan' => $waktu, 'lokasi' => 'GOR Unimal',
            'poster' => UploadedFile::fake()->image('poster.jpg'),
        ])->assertSessionHasNoErrors();

        $p = PengajuanAcara::firstOrFail();
        $this->assertSame('diproses', $p->status);
        $this->assertSame($badminton->ormawa_id, $p->ormawa_id);
        $this->assertSame(1, Lampiran::where('pengajuan_id', $p->pengajuan_id)->count());
        $this->get('/pengajuan')->assertSee('Diproses');

        // poster wajib
        $this->post("/dashboard/ukm/ajukan/{$badminton->ormawa_id}", [
            'kategori' => 'formal', 'judul' => 'X', 'deskripsi' => 'Y', 'waktu_pelaksanaan' => $waktu, 'lokasi' => 'Z',
        ])->assertSessionHasErrors('poster');

        // ===== admin: lihat pengajuan -> edit -> setujui =====
        auth()->logout();
        $this->loginAdmin();
        $this->get('/admin/pengajuan')->assertOk()->assertSee('Latihan Bersama');
        $this->get("/admin/pengajuan/{$p->pengajuan_id}")->assertOk()->assertSee('Disetujui');

        $this->post("/admin/pengajuan/{$p->pengajuan_id}/setujui", [
            'kategori' => 'formal', 'judul' => 'Latihan Bersama (Edit)', 'deskripsi' => 'Latihan terbuka diedit',
            'waktu_pelaksanaan' => $waktu, 'lokasi' => 'GOR Unimal',
        ])->assertRedirect('/admin/pengajuan');

        $p->refresh();
        $this->assertSame('diterima', $p->status);
        $this->assertSame('Latihan Bersama (Edit)', $p->judul);
        $berita = Berita::where('pengajuan_id', $p->pengajuan_id)->firstOrFail();
        $this->assertSame('tayang', $berita->status);
        $this->assertSame('Latihan terbuka diedit', $berita->isi);

        $this->get('/berita')->assertSee('Latihan Bersama (Edit)');
        // user mendapat notifikasi "diterima" + "berita baru"
        $this->assertDatabaseHas('notifikasi', ['user_id' => $user->user_id, 'tipe' => 'pengajuan_diterima', 'pengajuan_id' => $p->pengajuan_id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $user->user_id, 'tipe' => 'baru', 'berita_id' => $berita->berita_id]);

        // sudah direview -> tidak bisa disetujui ulang
        $this->post("/admin/pengajuan/{$p->pengajuan_id}/setujui", [
            'kategori' => 'formal', 'judul' => 'X', 'deskripsi' => 'Y', 'waktu_pelaksanaan' => $waktu, 'lokasi' => 'Z',
        ])->assertStatus(422);
    }

    public function test_tolak_mengubah_status_user_dan_tidak_tayang(): void
    {
        $user = $this->mahasiswa();
        $p = PengajuanAcara::create([
            'user_id' => $user->user_id, 'ormawa_id' => Ormawa::where('nama_ormawa', 'BEM FT')->value('ormawa_id'),
            'judul' => 'Seminar', 'kategori' => 'formal', 'deskripsi' => 'd', 'waktu_pelaksanaan' => now()->addDays(5), 'lokasi' => 'Aula',
        ]);

        $this->loginAdmin();
        $this->post("/admin/pengajuan/{$p->pengajuan_id}/tolak", ['catatan_admin' => ''])->assertSessionHasErrors('catatan_admin');
        $this->post("/admin/pengajuan/{$p->pengajuan_id}/tolak", ['catatan_admin' => 'Poster kurang jelas'])->assertRedirect();

        $this->assertSame('ditolak', $p->fresh()->status);
        $this->assertSame(0, Berita::count());
        $this->assertDatabaseHas('notifikasi', ['user_id' => $user->user_id, 'tipe' => 'pengajuan_ditolak']);

        $this->actingAs($user)->get('/pengajuan')->assertSee('Ditolak');
        $this->get("/pengajuan/{$p->pengajuan_id}")->assertSee('Poster kurang jelas');
    }

    public function test_user_tidak_bisa_melihat_pengajuan_orang_lain_dan_tidak_bisa_masuk_admin_api_sebagai_user(): void
    {
        $a = $this->mahasiswa('a@mhs.unimal.ac.id');
        $b = $this->mahasiswa('b@mhs.unimal.ac.id');
        $p = PengajuanAcara::create([
            'user_id' => $a->user_id, 'ormawa_id' => Ormawa::first()->ormawa_id, 'judul' => 'Rahasia A', 'kategori' => 'formal',
            'deskripsi' => 'd', 'waktu_pelaksanaan' => now()->addDay(), 'lokasi' => 'x',
        ]);
        $this->actingAs($b)->get("/pengajuan/{$p->pengajuan_id}")->assertNotFound();
    }

    /* ---------- Arsip otomatis tanggal + jam (#8 notes) ---------- */
    public function test_berita_lewat_waktu_otomatis_hilang_dan_diarsipkan(): void
    {
        $lewat = $this->berita('Acara Tadi Pagi', now()->subMinutes(5));
        $depan = $this->berita('Acara Nanti Malam', now()->addHours(3));

        // belum dijalankan scheduler pun, publik sudah tidak melihatnya
        $this->get('/berita')->assertDontSee('Acara Tadi Pagi')->assertSee('Acara Nanti Malam');
        $this->get("/berita/{$lewat->berita_id}")->assertNotFound();
        $this->getJson('/api/berita')->assertJsonMissing(['judul' => 'Acara Tadi Pagi']);

        $this->artisan('berita:arsipkan')->assertSuccessful();
        $this->assertSame('arsip', $lewat->fresh()->status);
        $this->assertNotNull($lewat->fresh()->archived_at);
        $this->assertSame('tayang', $depan->fresh()->status);

        // admin masih bisa pratinjau arsip, tapi tidak bisa menayangkan ulang yang sudah lewat
        $this->loginAdmin();
        $this->get("/admin/berita/{$lewat->berita_id}")->assertOk()->assertSee('Acara Tadi Pagi');
        $this->post("/admin/berita/{$lewat->berita_id}/tayangkan")->assertSessionHas('galat');
        $this->assertSame('arsip', $lewat->fresh()->status);
    }

    /* ---------- Notifikasi H-7..hari-H ---------- */
    public function test_pengingat_harian_hanya_untuk_user_terverifikasi_tanpa_duplikat(): void
    {
        $user = $this->mahasiswa('a@mhs.unimal.ac.id');
        $belum = new User(); $belum->nama = 'N'; $belum->email = 'n@mhs.unimal.ac.id'; $belum->password = 'x1234567'; $belum->role = 'user'; $belum->save();

        $b = $this->berita('Seminar 3 Hari Lagi', now()->addDays(3)->setTime(23, 59));

        $this->artisan('notifikasi:kirim')->assertSuccessful();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $user->user_id, 'berita_id' => $b->berita_id, 'tipe' => 'H-3']);
        $this->assertDatabaseMissing('notifikasi', ['user_id' => $belum->user_id]);
        $this->assertDatabaseMissing('notifikasi', ['user_id' => User::admin()->user_id]);

        $jumlah = Notifikasi::where('berita_id', $b->berita_id)->where('user_id', $user->user_id)->count();
        $this->artisan('notifikasi:kirim')->assertSuccessful();
        $this->assertSame($jumlah, Notifikasi::where('berita_id', $b->berita_id)->where('user_id', $user->user_id)->count(), 'tidak boleh ganda');

        // hari ke-2, 3, 4 berikutnya tetap menghasilkan notifikasi baru (H-2, H-1, hari-H)
        foreach (['H-2', 'H-1', 'hari_H'] as $tipe) {
            $this->travel(1)->days(); // perjalanan waktu bersifat kumulatif
            $this->artisan('notifikasi:kirim')->assertSuccessful();
            $this->assertDatabaseHas('notifikasi', ['user_id' => $user->user_id, 'berita_id' => $b->berita_id, 'tipe' => $tipe]);
        }
    }

    /* ---------- Web Push ---------- */
    public function test_langganan_push_disimpan_dipindah_antar_akun_dan_dihapus(): void
    {
        $a = $this->mahasiswa('a@mhs.unimal.ac.id');
        $b = $this->mahasiswa('b@mhs.unimal.ac.id');
        $sub = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123', 'keys' => ['p256dh' => 'BPUBLIC', 'auth' => 'AUTHSECRET']];

        $this->actingAs($a)->postJson('/push/langganan', $sub)->assertOk();
        $this->assertSame(1, PushLangganan::where('user_id', $a->user_id)->count());

        // perangkat yang sama dipakai akun lain -> pindah, bukan dobel
        $this->actingAs($b)->postJson('/push/langganan', $sub)->assertOk();
        $this->assertSame(1, PushLangganan::count());
        $this->assertSame($b->user_id, PushLangganan::first()->user_id);

        // akun lain tidak bisa menghapus langganan milik orang lain
        $this->actingAs($a)->deleteJson('/push/langganan', ['endpoint' => $sub['endpoint']])->assertOk();
        $this->assertSame(1, PushLangganan::count());
        $this->actingAs($b)->deleteJson('/push/langganan', ['endpoint' => $sub['endpoint']])->assertOk();
        $this->assertSame(0, PushLangganan::count());
    }

    public function test_service_worker_dan_manifest_tersedia_dan_notifikasi_tidak_error_tanpa_library_push(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('js/push.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        // approve tetap sukses walau paket minishlink/web-push belum terpasang / VAPID kosong
        $this->assertSame(0, app(\App\Services\PushService::class)->kirim([1], ['title' => 't', 'body' => 'b']));
    }

    /* ---------- API ---------- */
    public function test_api_register_hanya_email_kampus_dan_login_butuh_verifikasi(): void
    {
        Notification::fake();
        $this->postJson('/api/register', ['nama' => 'X', 'email' => 'x@gmail.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertStatus(422);
        $this->postJson('/api/register', ['nama' => 'X', 'email' => 'x@mhs.unimal.ac.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertCreated()->assertJsonMissing(['token']);
        $this->postJson('/api/login', ['email' => 'x@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertStatus(403);

        User::where('email', 'x@mhs.unimal.ac.id')->update(['email_verified_at' => now()]);
        $this->postJson('/api/login', ['email' => 'x@mhs.unimal.ac.id', 'password' => 'rahasia123'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_api_ormawa_filter_dan_pengajuan_butuh_ormawa(): void
    {
        $this->getJson('/api/ormawa?jenis=BEM')->assertOk()->assertJsonCount(8);
        $this->getJson('/api/ormawa')->assertOk()->assertJsonCount(68);

        $user = $this->mahasiswa();
        \Laravel\Sanctum\Sanctum::actingAs($user);
        $this->postJson('/api/pengajuan', [
            'kategori' => 'formal', 'judul' => 'X', 'deskripsi' => 'Y', 'waktu_pelaksanaan' => now()->addDay()->toDateTimeString(), 'lokasi' => 'Z',
        ])->assertStatus(422)->assertJsonValidationErrors(['ormawa_id', 'poster']);
    }
}
