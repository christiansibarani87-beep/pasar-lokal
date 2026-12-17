<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('whatsapp_phone')) {
            $this->merge(['whatsapp_phone' => PhoneNumber::local($this->input('whatsapp_phone')) ?? $this->input('whatsapp_phone')]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'whatsapp_phone' => ['nullable', 'string', 'max:20', PhoneNumber::uniqueRule($this->user()?->id)],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'nama_toko' => ['nullable', 'string', 'max:255'],
            'lokasi' => [Rule::requiredIf($this->user()?->role === 'seller'), 'nullable', 'string', 'max:255'],
            'kode_pos' => ['nullable', 'digits:5'],
            'store_province_code' => [Rule::requiredIf($this->user()?->role === 'seller'), 'nullable', 'regex:/^\d{2}$/'],
            'store_regency_code' => [Rule::requiredIf($this->user()?->role === 'seller'), 'nullable', 'regex:/^\d{2}\.\d{2}$/'],
            'store_district_code' => [Rule::requiredIf($this->user()?->role === 'seller'), 'nullable', 'regex:/^\d{2}\.\d{2}\.\d{2}$/'],
            'store_village_code' => [Rule::requiredIf($this->user()?->role === 'seller'), 'nullable', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'cerita_pengrajin' => ['nullable', 'string', 'max:3000'],
            'legalitas_usaha' => ['nullable', 'string', 'max:200'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

}
