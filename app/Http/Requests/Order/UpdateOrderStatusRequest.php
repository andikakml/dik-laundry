<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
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
            'service_status_step_id' => [
                'required',
                'integer',
                Rule::exists('service_status_steps', 'id'),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'unpaid_approval_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_status_step_id.required' => 'Tahapan status tujuan wajib dipilih.',
            'service_status_step_id.exists' => 'Tahapan status tujuan tidak valid.',
        ];
    }
}
