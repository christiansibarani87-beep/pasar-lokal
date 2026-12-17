<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'seller';
    }

    public function rules(): array
    {
        return ['resi' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_.\/]+$/']];
    }

    public function attributes(): array
    {
        return ['resi' => 'nomor resi'];
    }
}
