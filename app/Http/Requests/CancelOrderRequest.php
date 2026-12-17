<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['alasan_batal' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function attributes(): array
    {
        return ['alasan_batal' => 'alasan pembatalan'];
    }
}
