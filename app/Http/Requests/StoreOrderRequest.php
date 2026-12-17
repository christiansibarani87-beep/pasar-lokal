<?php

namespace App\Http\Requests;

use App\Services\RajaOngkirRateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'buyer';
    }

    public function rules(): array
    {
        // Saat RajaOngkir aktif, wilayah + layanan kurir wajib; kode pos hanya membantu mempersempit hasil.
        $shipping = app(RajaOngkirRateService::class)->configured();

        return [
            'kode_pos' => ['nullable', 'digits:5'],
            'kurir' => [Rule::requiredIf($shipping), 'nullable', 'string', 'max:40'],
            'layanan' => [Rule::requiredIf($shipping), 'nullable', 'string', 'max:40'],
            'variant_id' => ['nullable', 'integer'],
            'nomor_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10000'],
            'alamat' => ['required', 'string', 'min:10', 'max:2000'],
            'kota_tujuan' => ['required', 'string', 'min:2', 'max:120'],
            'province_code' => ['required', 'regex:/^\d{2}$/'],
            'regency_code' => ['required', 'regex:/^\d{2}\.\d{2}$/'],
            'district_code' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{2}$/'],
            'village_code' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
            'payment_method' => ['required', Rule::in(['cod', 'ewallet', 'bank_transfer'])],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'voucher_kode' => ['nullable', 'string', 'max:40'],
            'permintaan_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_hp.regex' => 'Format nomor HP tidak valid.',
            'alamat.min' => 'Alamat terlalu singkat, tulis alamat lengkap.',
        ];
    }
}
