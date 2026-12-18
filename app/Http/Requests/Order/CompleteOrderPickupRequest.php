<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteOrderPickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'settle_payment' => ['nullable', 'boolean'],
            'payment_method' => [
                'nullable',
                'required_if:settle_payment,1',
                Rule::enum(PaymentMethod::class),
            ],
            'payment_notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'unpaid_approval_reason' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_method.required_if' => 'Metode pembayaran wajib dipilih untuk melunasi tagihan saat pengambilan.',
            'payment_method.enum' => 'Metode pembayaran yang dipilih tidak valid.',
        ];
    }
}
