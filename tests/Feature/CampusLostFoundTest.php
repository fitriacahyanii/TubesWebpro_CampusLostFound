<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampusLostFoundTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(): User { return User::factory()->create(); }
    private function admin(): User { return User::factory()->admin()->create(); }

    /* ---------- Auth ---------- */

    public function test_register_membuat_mahasiswa(): void
    {
        $this->post('/registrasi', [
            'name' => 'Budi', 'nim' => '2210001', 'email' => 'budi@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'mahasiswa',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'budi@campus.test', 'role' => 'mahasiswa']);
    }

    public function test_register_admin_ditolak_secara_default(): void
    {
        $this->post('/registrasi', [
            'name' => 'Jahat', 'email' => 'x@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'x@campus.test']);
    }

    public function test_register_admin_boleh_jika_dikonfigurasi(): void
    {
        config(['campus.allow_admin_registration' => true]);

        $this->post('/registrasi', [
            'name' => 'Adm', 'email' => 'adm@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'adm@campus.test', 'role' => 'admin']);
    }

    public function test_login_mengarahkan_sesuai_role(): void
    {
        $m = $this->mahasiswa();
        $a = $this->admin();

        $this->post('/login', ['email' => $m->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        auth()->logout();
        $this->post('/login', ['email' => $a->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_gagal(): void
    {
        $m = $this->mahasiswa();
        $this->from('/login')->post('/login', ['email' => $m->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_halaman_terproteksi_butuh_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    /* ---------- Katalog ---------- */

    public function test_katalog_hanya_menampilkan_laporan_publik(): void
    {
        Item::factory()->terverifikasi()->create(['nama' => 'Payung Biru']);
        Item::factory()->dikembalikan()->create(['nama' => 'Botol Hijau']);
        Item::factory()->create(['nama' => 'Masih Menunggu']);
        Item::factory()->create(['nama' => 'Ditolak Item', 'status' => 'ditolak']);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('Payung Biru')->assertSee('Botol Hijau')
            ->assertDontSee('Masih Menunggu')->assertDontSee('Ditolak Item');
    }

    public function test_katalog_filter(): void
    {
        Item::factory()->terverifikasi()->hilang()->create(['nama' => 'Dompet Hitam', 'kategori' => 'Barang Pribadi', 'lokasi' => 'Perpustakaan']);
        Item::factory()->terverifikasi()->ditemukan()->create(['nama' => 'Charger', 'kategori' => 'Elektronik', 'lokasi' => 'Kantin']);

        $this->get('/katalog?nama=dompet')->assertSee('Dompet Hitam')->assertDontSee('Charger');
        $this->get('/katalog?kategori=Elektronik')->assertSee('Charger')->assertDontSee('Dompet Hitam');
        $this->get('/katalog?lokasi=kantin')->assertSee('Charger')->assertDontSee('Dompet Hitam');
        $this->get('/katalog?status=hilang')->assertSee('Dompet Hitam')->assertDontSee('Charger');
    }

    public function test_detail_tidak_membocorkan_ciri_rahasia(): void
    {
        $item = Item::factory()->terverifikasi()->create(['ciri_rahasia' => 'RAHASIA-123']);
        $this->get(route('katalog.show', $item))->assertOk()->assertDontSee('RAHASIA-123');
    }

    public function test_detail_laporan_belum_terverifikasi_hanya_untuk_pemilik_dan_admin(): void
    {
        $item = Item::factory()->create();

        $this->get(route('katalog.show', $item))->assertNotFound();
        $this->actingAs($this->mahasiswa())->get(route('katalog.show', $item))->assertNotFound();
        $this->actingAs($item->pelapor)->get(route('katalog.show', $item))->assertOk();
        $this->actingAs($this->admin())->get(route('katalog.show', $item))->assertOk();
    }

    /* ---------- Laporan ---------- */

    public function test_mahasiswa_membuat_laporan_dengan_status_menunggu(): void
    {
        Storage::fake('public');
        $m = $this->mahasiswa();

        $this->actingAs($m)->post('/laporan', [
            'jenis' => 'hilang', 'nama' => 'Dompet Hitam', 'kategori' => 'Barang Pribadi',
            'tanggal' => now()->toDateString(), 'lokasi' => 'Perpustakaan',
            'ciri_rahasia' => 'Ada foto KTP', 'foto' => UploadedFile::fake()->image('dompet.jpg'),
        ])->assertRedirect(route('status.index'));

        $item = Item::firstWhere('nama', 'Dompet Hitam');
        $this->assertSame('menunggu', $item->status);
        $this->assertSame($m->id, $item->user_id);
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_status_tidak_bisa_diisi_dari_request(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)->post('/laporan', [
            'jenis' => 'hilang', 'nama' => 'X', 'kategori' => 'Lainnya', 'tanggal' => now()->toDateString(),
            'lokasi' => 'Y', 'status' => 'terverifikasi', 'user_id' => 999,
        ]);

        $this->assertDatabaseHas('items', ['nama' => 'X', 'status' => 'menunggu', 'user_id' => $m->id]);
    }

    public function test_validasi_laporan(): void
    {
        $this->actingAs($this->mahasiswa())->post('/laporan', [
            'jenis' => 'aneh', 'kategori' => 'Tidak Ada', 'tanggal' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['jenis', 'nama', 'kategori', 'tanggal', 'lokasi']);
    }

    public function test_guest_dan_admin_tidak_bisa_membuat_laporan(): void
    {
        $data = ['jenis' => 'hilang', 'nama' => 'X', 'kategori' => 'Lainnya', 'tanggal' => now()->toDateString(), 'lokasi' => 'Y'];

        $this->post('/laporan', $data)->assertRedirect(route('login'));
        $this->actingAs($this->admin())->post('/laporan', $data)->assertForbidden();
    }

    public function test_status_laporan_hanya_milik_sendiri_dan_menampilkan_alasan(): void
    {
        $m = $this->mahasiswa();
        Item::factory()->for($m, 'pelapor')->create(['nama' => 'Milik Saya', 'status' => 'ditolak', 'alasan_penolakan' => 'Foto buram']);
        Item::factory()->create(['nama' => 'Milik Orang Lain']);

        $this->actingAs($m)->get('/status-laporan')
            ->assertSee('Milik Saya')->assertSee('Foto buram')->assertDontSee('Milik Orang Lain');
    }

    /* ---------- Klaim ---------- */

    private function klaimPayload(Item $item): array
    {
        return [
            'item_id' => $item->id,
            'bukti_teks' => 'Ada stiker bintang di dalam',
            'bukti_foto' => UploadedFile::fake()->image('bukti.jpg'),
        ];
    }

    public function test_mahasiswa_mengajukan_klaim(): void
    {
        Storage::fake('local');
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $m = $this->mahasiswa();

        $this->actingAs($m)->post('/klaim', $this->klaimPayload($item))->assertRedirect(route('klaim.index'));

        $claim = Claim::first();
        $this->assertSame('menunggu', $claim->status);
        Storage::disk('local')->assertExists($claim->bukti_foto);
    }

    public function test_klaim_tidak_bisa_untuk_barang_sendiri_belum_terverifikasi_atau_ganda(): void
    {
        Storage::fake('local');
        $m = $this->mahasiswa();

        $milikSendiri = Item::factory()->ditemukan()->terverifikasi()->for($m, 'pelapor')->create();
        $belumVerif = Item::factory()->ditemukan()->create();
        $hilang = Item::factory()->hilang()->terverifikasi()->create();
        $ok = Item::factory()->ditemukan()->terverifikasi()->create();

        foreach ([$milikSendiri, $belumVerif, $hilang] as $item) {
            $this->actingAs($m)->post('/klaim', $this->klaimPayload($item));
        }
        $this->assertSame(0, Claim::count());

        $this->actingAs($m)->post('/klaim', $this->klaimPayload($ok));
        $this->actingAs($m)->post('/klaim', $this->klaimPayload($ok));
        $this->assertSame(1, Claim::count());
    }

    public function test_klaim_wajib_bukti(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $this->actingAs($this->mahasiswa())->post('/klaim', ['item_id' => $item->id])
            ->assertSessionHasErrors(['bukti_teks', 'bukti_foto']);
    }

    /* ---------- Admin ---------- */

    public function test_mahasiswa_tidak_bisa_mengakses_admin(): void
    {
        $item = Item::factory()->create();
        $m = $this->mahasiswa();

        $this->actingAs($m)->get('/admin')->assertForbidden();
        $this->actingAs($m)->post(route('admin.laporan.verifikasi', $item))->assertForbidden();
        $this->assertSame('menunggu', $item->fresh()->status);
    }

    public function test_admin_verifikasi_dan_tolak_laporan(): void
    {
        $admin = $this->admin();
        $a = Item::factory()->create();
        $b = Item::factory()->create();

        $this->actingAs($admin)->post(route('admin.laporan.verifikasi', $a))->assertRedirect();
        $this->assertSame('terverifikasi', $a->fresh()->status);

        $this->actingAs($admin)->post(route('admin.laporan.tolak', $b), [])->assertSessionHasErrors('alasan');
        $this->actingAs($admin)->post(route('admin.laporan.tolak', $b), ['alasan' => 'Kurang jelas']);
        $this->assertSame('ditolak', $b->fresh()->status);
        $this->assertSame('Kurang jelas', $b->fresh()->alasan_penolakan);
    }

    public function test_alur_klaim_setujui_lalu_kembalikan(): void
    {
        $admin = $this->admin();
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $c1 = Claim::factory()->for($item)->create();
        $c2 = Claim::factory()->for($item)->create();

        $this->actingAs($admin)->post(route('admin.klaim.kembalikan', $c1))->assertSessionHas('error'); // belum disetujui
        $this->actingAs($admin)->post(route('admin.klaim.setujui', $c1));
        $this->assertSame('disetujui', $c1->fresh()->status);

        // klaim kedua tidak boleh ikut disetujui
        $this->actingAs($admin)->post(route('admin.klaim.setujui', $c2))->assertSessionHas('error');
        $this->assertSame('menunggu', $c2->fresh()->status);

        $this->actingAs($admin)->post(route('admin.klaim.kembalikan', $c1));
        $this->assertSame('dikembalikan', $item->fresh()->status);
        $this->assertNotNull($c1->fresh()->dikembalikan_at);
        $this->assertSame('ditolak', $c2->fresh()->status);
    }

    public function test_foto_bukti_hanya_untuk_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-klaim/a.jpg', 'x');
        $claim = Claim::factory()->create(['bukti_foto' => 'bukti-klaim/a.jpg']);

        $this->actingAs($this->mahasiswa())->get(route('admin.klaim.bukti', $claim))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.klaim.bukti', $claim))->assertOk();
    }

    public function test_dashboard_admin_menampilkan_statistik(): void
    {
        Item::factory()->count(2)->create();
        Item::factory()->terverifikasi()->create();

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Laporan menunggu');
    }
}
