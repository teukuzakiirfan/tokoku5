<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = ['nama_produk', 'kategori', 'harga', 'stok', 'barcode', 'satuan', 'deskripsi', 'gambar'];

    protected $casts = ['harga' => 'integer', 'stok' => 'integer'];

    /** true bila gambar adalah file hasil upload (bukan URL luar). */
    public function gambarLokal(): bool
    {
        return $this->gambar && ! preg_match('#^https?://#i', $this->gambar);
    }

    public function getGambarUrlAttribute(): ?string
    {
        $productImages = [
            'Aqua Air Mineral Botol 600ml' => 'aqua-600ml.svg',
            'Indomie Goreng Spesial 85g' => 'indomie-goreng.svg',
            'Indomie Kuah Ayam Bawang 75g' => 'indomie-kuah.svg',
            'Teh Botol Sosro Kotak 250ml' => 'teh-botol.svg',
            'Kopi Kapal Api Spesial Mix 10x24g' => 'kopi-kapal-api.svg',
            'Ultra Milk Susu UHT Cokelat 250ml' => 'ultra-milk.svg',
            'Chitato Sapi Panggang 68g' => 'chitato.svg',
            'Oreo Vanila Sandwich Biscuit 133g' => 'oreo.svg',
            'SilverQueen Cashew Milk Chocolate 58g' => 'silverqueen.svg',
            'Beras Ramos Super 5kg' => 'beras.svg',
            'Minyak Goreng Tropical Pouch 2L' => 'minyak-goreng.svg',
            'Gulaku Gula Pasir Tebu 1kg' => 'gulaku.svg',
        ];

        if (isset($productImages[$this->nama_produk])) {
            return asset('images/products/' . $productImages[$this->nama_produk]);
        }

        if (! $this->gambar) {
            $categoryImages = [
                'Makanan' => 'makanan.jpg',
                'Minuman' => 'minuman.jpg',
                'Snack' => 'snack.jpg',
                'Sembako' => 'sembako.jpg',
                'Kebutuhan Rumah' => 'kebutuhan-rumah.jpg',
                'Perawatan Pribadi' => 'perawatan-pribadi.jpg',
                'Obat & Kesehatan' => 'obat-kesehatan.jpg',
            ];

            $filename = $categoryImages[$this->kategori] ?? null;

            return $filename ? asset('images/categories/' . $filename) : null;
        }

        if (str_starts_with($this->gambar, 'images/')) {
            return asset($this->gambar);
        }

        return $this->gambarLokal() ? asset('storage/' . $this->gambar) : $this->gambar;
    }
}
