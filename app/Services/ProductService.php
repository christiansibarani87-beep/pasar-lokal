<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Penyimpanan produk (foto & varian) yang dipakai bersama oleh web dan API. */
class ProductService
{
    /** @return array<int, array{id:?int,jenis:?string,ukuran:?string,harga:float,stok:int}> */
    public function variantRows(array $validated): array
    {
        return collect($validated['variants'] ?? [])->map(fn ($row) => [
            'id' => filled($row['id'] ?? null) ? (int) $row['id'] : null,
            'jenis' => filled($row['jenis'] ?? null) ? $row['jenis'] : null,
            'ukuran' => filled($row['ukuran'] ?? null) ? $row['ukuran'] : null,
            'harga' => (float) $row['harga'],
            'stok' => (int) $row['stok'],
        ])->all();
    }

    public const FIELDS = ['category_id', 'nama_produk', 'deskripsi', 'harga', 'stok', 'asal_daerah', 'berat_gram', 'cerita', 'bahan', 'sertifikasi', 'preorder_days'];

    public function create(User $seller, array $validated, array $files = [], array $urls = []): Product
    {
        return DB::transaction(function () use ($seller, $validated, $files, $urls) {
            $attributes = collect($validated)->only(self::FIELDS)->all();
            $attributes['harga'] = $attributes['harga'] ?? 0;
            $attributes['stok'] = $attributes['stok'] ?? 0;
            $attributes['berat_gram'] = $attributes['berat_gram'] ?? config('pasarlokal.shipping.default_weight_gram', 500);
            $attributes['seller_id'] = $seller->id;
            $attributes['nama_penjual'] = $seller->nama_tampil;
            $attributes['is_active'] = true;

            $product = Product::create($attributes);

            $this->saveVariants($product, $this->variantRows($validated));
            $this->appendImages($product, $files, $urls);

            return $product;
        });
    }

    /**
     * Ubah data produk (dipakai API). $variantsSent=false (PATCH tanpa 'variants') membiarkan varian apa adanya.
     * Foto lewat JSON hanya bisa menambah URL; upload/hapus foto tetap lewat form web.
     */
    public function update(User $seller, Product $product, array $validated, bool $variantsSent = true, array $urls = []): Product
    {
        return DB::transaction(function () use ($seller, $product, $validated, $variantsSent, $urls) {
            $product->ensureGalleryRow();

            $rows = $variantsSent ? $this->variantRows($validated) : null;
            $attributes = collect($validated)->only(self::FIELDS)->all();
            if ($rows) {
                unset($attributes['harga'], $attributes['stok']); // dihitung dari varian
            }
            $attributes['nama_penjual'] = $seller->nama_tampil;
            $product->update($attributes);

            if ($urls) {
                $this->appendImages($product, [], $urls);
            }
            if ($rows !== null) {
                $this->saveVariants($product, $rows);
            }

            return $product;
        });
    }

    /**
     * Hapus produk. Bila sudah punya riwayat pesanan, produk hanya diarsipkan (is_active=false)
     * agar riwayat pesanan tetap utuh. @return bool true = diarsipkan, false = dihapus permanen.
     */
    public function remove(Product $product): bool
    {
        if ($product->orders()->exists()) {
            $product->update(['is_active' => false]);

            return true;
        }

        foreach ($product->images as $image) {
            if (!$image->isRemote()) {
                $this->deleteStoredImage($image->path);
            }
        }
        $this->deleteStoredImage($product->gambar);
        $product->delete();

        return false;
    }

    /** Menyamakan varian di database dengan yang dikirim, lalu menghitung ulang harga & stok. */
    public function saveVariants(Product $product, array $rows): void
    {
        $keepIds = [];
        foreach ($rows as $row) {
            $payload = collect($row)->only(['jenis', 'ukuran', 'harga', 'stok'])->all();
            $variant = $row['id'] ? $product->variants()->whereKey($row['id'])->first() : null;

            if ($variant) {
                $variant->update($payload);
            } else {
                $variant = $product->variants()->create($payload);
            }
            $keepIds[] = $variant->id;
        }

        // Riwayat pesanan menyimpan label varian sendiri, jadi varian yang dihapus aman.
        $product->variants()->whereNotIn('id', $keepIds)->delete();
        $product->unsetRelation('variants');
        $product->syncFromVariants();
    }

    public function appendImages(Product $product, array $files, array $urls): void
    {
        $next = (int) $product->images()->max('urutan');
        $hasAny = $product->images()->exists();

        foreach ($files as $file) {
            $product->images()->create(['path' => $this->storeOptimized($file), 'urutan' => $hasAny ? ++$next : $next]);
            $hasAny = true;
        }

        foreach ($urls as $url) {
            $product->images()->create(['path' => $url, 'urutan' => $hasAny ? ++$next : $next]);
            $hasAny = true;
        }

        $product->syncCover();
    }

    public const MAX_IMAGE_SIDE = 1600;

    /**
     * Menyimpan foto dalam bentuk lebih ringan: sisi terpanjang maks. 1600 px dan format WebP.
     * Bila GD/WebP tidak tersedia, file GIF, atau hasilnya justru lebih besar, file asli disimpan apa adanya.
     */
    public function storeOptimized(UploadedFile $file, string $dir = 'produk'): string
    {
        $original = fn () => $file->store($dir, 'public');

        try {
            if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp') || $file->getMimeType() === 'image/gif') {
                return $original();
            }

            $raw = file_get_contents($file->getRealPath());
            $img = $raw === false ? false : @imagecreatefromstring($raw);
            if (!$img) {
                return $original();
            }

            // Perbaiki orientasi foto dari kamera HP (EXIF) agar tidak tampil miring.
            if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
                $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
                $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
                if ($angle !== 0 && ($rotated = imagerotate($img, $angle, 0))) {
                    $img = $rotated;
                }
            }

            $w = imagesx($img);
            $h = imagesy($img);
            $resized = max($w, $h) > self::MAX_IMAGE_SIDE;
            if ($resized) {
                $scale = self::MAX_IMAGE_SIDE / max($w, $h);
                $img = imagescale($img, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))) ?: $img;
            }

            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
            ob_start();
            imagewebp($img, null, 82);
            $webp = (string) ob_get_clean();

            if ($webp === '' || (!$resized && strlen($webp) >= strlen((string) $raw))) {
                return $original();
            }

            $path = $dir.'/'.Str::uuid().'.webp';
            Storage::disk('public')->put($path, $webp);

            return $path;
        } catch (Throwable) {
            return $original();
        }
    }

    public function deleteStoredImage(?string $image): void
    {
        if (!$image || filter_var($image, FILTER_VALIDATE_URL)) {
            return;
        }

        $path = preg_replace('#^(public/|storage/)#', '', ltrim($image, '/'));
        Storage::disk('public')->delete($path);
    }
}
