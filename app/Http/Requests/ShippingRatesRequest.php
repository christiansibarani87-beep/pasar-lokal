<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShippingRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'buyer';
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10000'],
            'kode_pos' => ['nullable', 'digits:5'],
            'province_code' => ['required', 'regex:/^\d{2}$/'],
            'regency_code' => ['required', 'regex:/^\d{2}\.\d{2}$/'],
            'district_code' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{2}$/'],
            'village_code' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
        ];
    }
}
