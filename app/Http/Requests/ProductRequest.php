<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Validasi tambah & ubah produk (termasuk banyak foto dan varian jenis/ukuran). */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'seller';
    }

    /** true bila klien mengirim 'variants' (PUT/POST selalu dianggap mengirim; PATCH hanya bila ada). */
    protected bool $variantsSent = true;

    public function variantsSent(): bool
    {
        return $this->variantsSent;
    }

    /** Baris varian yang benar-benar kosong dibuang sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $this->variantsSent = !$this->isMethod('PATCH') || $this->has('variants');

        $rows = collect($this->input('variants', []))
            ->filter(fn ($row) => is_array($row) && collect($row)->except('id')->filter(fn ($v) => filled($v))->isNotEmpty())
            ->map(fn ($row) => [
                'id' => $row['id'] ?? null,
                'jenis' => isset($row['jenis']) ? trim((string) $row['jenis']) : null,
                'ukuran' => isset($row['ukuran']) ? trim((string) $row['ukuran']) : null,
                'harga' => $row['harga'] ?? null,
                'stok' => $row['stok'] ?? null,
            ])->values()->all();

        $this->merge(['variants' => $rows]);
    }

    public function hasVariants(): bool
    {
        return !empty($this->input('variants'));
    }

    public function rules(): array
    {
        $variants = $this->hasVariants();

        $rules = [
            'category_id' => ['required', 'exists:categories,id'],
            'nama_produk' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'min:20', 'max:5000'],
            'harga' => [$variants ? 'nullable' : 'required', 'numeric', 'min:0'],
            'stok' => [$variants ? 'nullable' : 'required', 'integer', 'min:0'],
            'asal_daerah' => ['required', 'string', 'max:255'],
            'berat_gram' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'cerita' => ['nullable', 'string', 'max:3000'],
            'bahan' => ['nullable', 'string', 'max:150'],
            'sertifikasi' => ['nullable', 'string', 'max:200'],
            'preorder_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'gambar' => ['nullable', 'url', 'max:2048'],
            'gambar_files' => ['nullable', 'array', 'max:'.Product::MAX_IMAGES],
            'gambar_files.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif', 'max:5120'],
            'hapus_gambar' => ['nullable', 'array'],
            'hapus_gambar.*' => ['integer'],
            'sampul_id' => ['nullable', 'integer'],
            'variants' => ['nullable', 'array', 'max:30'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.jenis' => ['nullable', 'string', 'max:60', 'required_without:variants.*.ukuran'],
            'variants.*.ukuran' => ['nullable', 'string', 'max:60', 'required_without:variants.*.jenis'],
            'variants.*.harga' => ['required', 'numeric', 'min:0'],
            'variants.*.stok' => ['required', 'integer', 'min:0'],
        ];

        // PATCH = ubah sebagian: kolom wajib hanya divalidasi bila dikirim.
        if ($this->isMethod('PATCH')) {
            foreach (['category_id', 'nama_produk', 'deskripsi', 'harga', 'stok', 'asal_daerah'] as $key) {
                $rules[$key] = array_merge(['sometimes'], array_values(array_diff($rules[$key], ['required'])));
            }
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // Kombinasi jenis + ukuran harus unik.
            $keys = collect($this->input('variants', []))->map(fn ($r) => mb_strtolower(($r['jenis'] ?? '').'|'.($r['ukuran'] ?? '')));
            if ($keys->count() !== $keys->unique()->count()) {
                $validator->errors()->add('variants', 'Ada kombinasi jenis dan ukuran yang sama. Setiap varian harus unik.');
            }

            // Batas jumlah foto (foto lama yang tersisa + foto baru).
            $existing = 0;
            if ($id = $this->route('id')) {
                $product = Product::where('seller_id', $this->user()->id)->with('images')->find($id);
                $remove = array_map('intval', (array) $this->input('hapus_gambar', []));
                $existing = $product ? $product->images->reject(fn ($i) => in_array($i->id, $remove, true))->count() : 0;
            }
            $incoming = count($this->file('gambar_files', [])) + ($this->filled('gambar') ? 1 : 0);
            if ($existing + $incoming > Product::MAX_IMAGES) {
                $validator->errors()->add('gambar_files', 'Maksimal '.Product::MAX_IMAGES.' foto per produk.');
            }
        }];
    }
}
