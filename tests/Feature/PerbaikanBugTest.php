<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerbaikanBugTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Boss', 'username' => 'admin', 'password' => 'rahasia123', 'role' => 'admin', 'status' => 'aktif']);
    }

    private function kasir(string $username = 'Rafiqil'): User
    {
        return User::create(['name' => 'Kasir ' . $username, 'username' => $username, 'password' => 'rahasia123', 'role' => 'kasir', 'status' => 'aktif']);
    }

    private function produk(int $stok = 10, int $harga = 5000, string $barcode = '111'): Produk
    {
        return Produk::create(['nama_produk' => 'Produk ' . $barcode, 'kategori' => 'Snack', 'harga' => $harga, 'stok' => $stok, 'barcode' => $barcode, 'satuan' => 'Bungkus']);
    }

    private function checkout(User $u, array $items, string $metode = 'Tunai', int $bayar = 1000000)
    {
        return $this->actingAs($u)->postJson('/kasir/checkout', ['items' => $items, 'metode' => $metode, 'bayar' => $bayar]);
    }

    // B-01 / B-02
    public function test_tombol_demo_dibuat_dari_database_dan_placeholder_jelas(): void
    {
        config(['app.debug' => true, 'tokoku.demo_password' => '123']);
        $this->admin();
        $this->kasir('Rafiqil');

        $res = $this->get('/login')->assertOk();
        $res->assertSee('data-username="Rafiqil"', false);
        $res->assertSee('data-password="123"', false);
        $res->assertDontSee('data-username="budi"', false);
        $res->assertSee('Masukkan kata sandi', false);
        $res->assertDontSee('placeholder="••••••"', false);
    }

    public function test_tombol_demo_tidak_tampil_saat_debug_mati(): void
    {
        config(['app.debug' => false]);
        $this->admin();
        $this->get('/login')->assertOk()->assertDontSee('demo-btn', false);
    }

    public function test_login_berhasil_salah_dan_nonaktif(): void
    {
        $this->admin();
        $this->post('/login', ['username' => 'admin', 'password' => 'rahasia123'])->assertRedirect(route('pos'));
        $this->post('/logout');

        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('username');

        User::create(['name' => 'Ahmad', 'username' => 'ahmad', 'password' => 'rahasia123', 'role' => 'kasir', 'status' => 'nonaktif']);
        $this->post('/login', ['username' => 'ahmad', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['username' => 'Akun ini dinonaktifkan. Hubungi admin.']);
    }

    // B-03
    public function test_seeder_tidak_menimpa_akun_yang_sudah_ada(): void
    {
        $a = User::create(['name' => 'Boss Rull', 'username' => 'admin', 'password' => 'rahasia123', 'role' => 'admin', 'status' => 'aktif']);
        $this->seed(DatabaseSeeder::class);

        $a->refresh();
        $this->assertSame('Boss Rull', $a->name);
        $this->assertTrue(\Hash::check('rahasia123', $a->password));
    }

    // B-04 / B-06
    public function test_zona_waktu_dan_bahasa_indonesia(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->post('/login', [])->assertSessionHasErrors(['username' => 'Username wajib diisi.']);
    }

    // B-05
    public function test_login_dibatasi_lima_percobaan_per_menit(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertStatus(302);
        }
        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_password_akun_minimal_delapan_karakter(): void
    {
        $this->actingAs($this->admin())
            ->post('/pengguna', ['name' => 'X', 'username' => 'xx', 'password' => '1234567', 'role' => 'kasir', 'status' => 'aktif'])
            ->assertSessionHasErrors('password');
    }

    // B-07
    public function test_checkout_mengurangi_stok_dan_menolak_stok_kurang(): void
    {
        $k = $this->kasir();
        $p = $this->produk(stok: 5, harga: 4000);

        $this->checkout($k, [['id' => $p->id, 'qty' => 2]])->assertOk();
        $this->assertSame(3, $p->fresh()->stok);

        $this->checkout($k, [['id' => $p->id, 'qty' => 4]])->assertStatus(422);
        $this->assertSame(3, $p->fresh()->stok, 'stok tidak boleh berubah/minus saat ditolak');
        $this->assertSame(1, Transaksi::count());
    }

    public function test_item_ganda_dijumlahkan_dan_invoice_berurutan(): void
    {
        $k = $this->kasir();
        $p = $this->produk(stok: 5);

        $r1 = $this->checkout($k, [['id' => $p->id, 'qty' => 1], ['id' => $p->id, 'qty' => 1]])->assertOk();
        $r2 = $this->checkout($k, [['id' => $p->id, 'qty' => 1]])->assertOk();

        $this->assertSame(2, $p->fresh()->stok); // 5 - (1+1) - 1
        $prefix = 'TRX-' . now()->format('Ymd') . '-';
        $this->assertSame($prefix . '0001', $r1->json('invoice'));
        $this->assertSame($prefix . '0002', $r2->json('invoice'));
    }

    public function test_pembayaran_kurang_membatalkan_semua_perubahan(): void
    {
        $k = $this->kasir();
        $p = $this->produk(stok: 5, harga: 10000);

        $this->checkout($k, [['id' => $p->id, 'qty' => 2]], 'Tunai', 5000)->assertStatus(422);
        $this->assertSame(5, $p->fresh()->stok);
        $this->assertSame(0, Transaksi::count());
    }

    // B-08
    public function test_csv_aman_dari_formula_dan_punya_bom(): void
    {
        $a = $this->admin();
        Transaksi::create(['nomor_invoice' => 'TRX-1', 'user_id' => $a->id, 'kasir_nama' => 'Boss', 'total' => 1000, 'bayar' => 1000, 'kembalian' => 0, 'metode_pembayaran' => 'Tunai', 'catatan' => '=HYPERLINK("http://x","klik")']);

        $csv = $this->actingAs($a)->get('/laporan/unduh?periode=semua')->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    // B-09
    public function test_daftar_akun_menampilkan_admin_paling_atas(): void
    {
        $this->kasir('Rais');
        $a = $this->admin();
        $this->kasir('Zaki');

        $res = $this->actingAs($a)->get('/pengguna')->assertOk();
        $res->assertSeeInOrder(['Boss', 'Kasir Rais', 'Kasir Zaki']);
    }

    // B-10 / B-11 / B-12 (kode JavaScript di halaman kasir)
    public function test_script_halaman_kasir_sudah_diperbaiki(): void
    {
        $k = $this->kasir();
        $this->produk();
        $html = $this->actingAs($k)->get('/kasir')->assertOk()->getContent();

        $this->assertStringContainsString("this.outerHTML='<div class=nf>Tanpa Foto</div>'", $html);
        $this->assertStringNotContainsString('this.parentNode.innerHTML', $html);
        $this->assertStringContainsString('sedang habis.', $html);
        $this->assertStringContainsString('else if (add(p.id))', $html);
        $this->assertStringContainsString('res.status === 419', $html);
        $this->assertStringContainsString('res.json().catch', $html);
    }

    // Keterhubungan halaman
    public function test_semua_halaman_utama_terhubung(): void
    {
        $a = $this->admin();
        $p = $this->produk();
        $this->actingAs($a)->postJson('/kasir/checkout', ['items' => [['id' => $p->id, 'qty' => 1]], 'metode' => 'Tunai', 'bayar' => 10000])->assertOk();
        $trx = Transaksi::first();

        foreach (['/kasir', '/produk', '/produk/create', "/produk/{$p->id}/edit", '/riwayat', "/riwayat/{$trx->id}/struk", "/riwayat/{$trx->id}/struk.txt", '/laporan', '/pengguna', '/pengguna/create', "/pengguna/{$a->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_kasir_tidak_boleh_masuk_halaman_admin(): void
    {
        $k = $this->kasir();
        foreach (['/laporan', '/pengguna', '/produk/create'] as $url) {
            $this->actingAs($k)->get($url)->assertForbidden();
        }
    }
}
