<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'seller';
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Order::STATUSES)],
            // Menolak/membatalkan pesanan wajib menyertakan alasan.
            'resi' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_.\/]+$/'],
            'alasan_batal' => ['required_if:status,Dibatalkan', 'nullable', 'string', 'min:3', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['alasan_batal' => 'alasan pembatalan'];
    }
}
