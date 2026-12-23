# Daftar Perbaikan Bug (9 Desember 2026)

| ID | Perbaikan | File |
|---|---|---|
| B-01 | Tombol demo dibuat dari tabel `users`; klik hanya mengisi username + password demo, tombol Masuk ditekan sendiri | `AuthController.php`, `auth/login.blade.php`, `config/tokoku.php` |
| B-02 | Placeholder username/password diganti teks yang jelas | `auth/login.blade.php` |
| B-03 | `updateOrCreate` diganti `firstOrCreate` (akun yang sudah ada tidak ditimpa) | `DatabaseSeeder.php` |
| B-04 | Zona waktu `Asia/Jakarta` (`APP_TIMEZONE`) | `config/app.php`, `.env.example` |
| B-05 | `throttle:5,1` pada login; minimal password 8 karakter | `routes/web.php`, `UserController.php`, `users/form.blade.php` |
| B-06 | Terjemahan Indonesia (`lang/id`), `APP_LOCALE=id` | `lang/id/*`, `.env.example` |
| B-07 | Pengurangan stok atomik; invoice dari nomor terakhir + ulang saat bentrok | `PosController.php` |
| B-08 | Sanitasi CSV injection + BOM UTF-8 | `ReportController.php` |
| B-09 | `orderBy('role')` agar admin tampil di atas | `UserController.php` |
| B-10 | `onerror` hanya mengganti elemen gambar | `pos/index.blade.php` |
| B-11 | Pesan saat produk habis / barcode tidak ditemukan; kolom barcode hanya dikosongkan bila berhasil | `pos/index.blade.php` |
| B-12 | Status 419/401 ditangani, `res.json()` diberi pengaman | `pos/index.blade.php` |
| B-13 | README mengarah ke SETUP.md; `storage:link` tercantum | `README.md`, `SETUP.md` |

Pengujian: `php artisan test` (tests/Feature/PerbaikanBugTest.php) lulus 17 tes, dan alur login admin lalu membuka halaman kasir, produk, riwayat, laporan, unduh CSV, dan pengguna sudah dicoba di server lokal dengan database yang ada.

Catatan: folder `resources/app` adalah salinan lama folder `app` yang tidak dipakai Laravel (autoload hanya membaca `app/`). Aman dihapus.
