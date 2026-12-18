<?php

namespace App\Http\Requests\Service;

use App\Enums\StatusStepKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'price_per_kg' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'estimated_duration_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'steps' => ['required', 'array', 'min:3'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.name' => ['required', 'string', 'max:100'],
            'steps.*.step_key' => ['required', Rule::enum(StatusStepKey::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama layanan wajib diisi.',
            'price_per_kg.required' => 'Harga per kilogram wajib diisi.',
            'price_per_kg.numeric' => 'Harga per kilogram harus berupa angka.',
            'price_per_kg.min' => 'Harga per kilogram minimal Rp500.',
            'estimated_duration_hours.required' => 'Estimasi pengerjaan wajib diisi.',
            'estimated_duration_hours.min' => 'Estimasi pengerjaan minimal 1 jam.',
            'steps.required' => 'Tahapan pengerjaan wajib diisi.',
            'steps.min' => 'Minimal harus ada 3 tahapan (Diterima, Siap Diambil, Selesai).',
            'steps.*.name.required' => 'Nama setiap tahapan tidak boleh kosong.',
        ];
    }
}
