# TokoKu POS

Sistem kasir (Point of Sale) dan manajemen penjualan berbasis Laravel.

Panduan pemasangan lengkap ada di [SETUP.md](SETUP.md). Ringkasnya:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link      # wajib agar foto produk hasil upload tampil
php artisan serve
```

Buka http://localhost:8000. Akun demo muncul di halaman login saat `APP_DEBUG=true`
(password diatur lewat `DEMO_PASSWORD` di `.env`). Sebelum dipakai sungguhan: set `APP_DEBUG=false`,
hapus `DEMO_PASSWORD`, dan ganti semua password lewat menu Kelola Akun.
