<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filter katalog. Bersifat "lenient": nilai yang tidak valid diabaikan (bukan error/redirect),
 * sehingga pencarian langsung (AJAX) tidak pernah rusak oleh input aneh.
 */
class ProductFilterRequest extends FormRequest
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'rating', 'best_seller', 'name'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'daerah' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        // sengaja tidak melempar exception; filters() hanya memakai field yang valid.
    }

    /** @return array<string, mixed> filter yang sudah bersih. */
    public function filters(): array
    {
        $valid = $this->validator ? $this->validator->valid() : $this->validated();
        $f = array_filter($valid, fn ($v) => $v !== null && $v !== '');

        if (isset($f['q'])) {
            $f['q'] = trim($f['q']);
        }
        if (isset($f['min_price'], $f['max_price']) && (float) $f['min_price'] > (float) $f['max_price']) {
            [$f['min_price'], $f['max_price']] = [$f['max_price'], $f['min_price']];
        }

        return $f;
    }
}
