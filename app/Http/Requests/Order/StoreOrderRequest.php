<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use App\Services\CustomerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('weight_kg')) {
            $rawWeight = str_replace(',', '.', trim((string) $this->input('weight_kg')));
            $updates['weight_kg'] = $rawWeight;
        }

        if ($this->input('customer_mode') === 'new' && $this->has('new_customer_phone')) {
            $updates['new_customer_phone'] = CustomerService::normalizePhone((string) $this->input('new_customer_phone'));
        }

        if (is_array($this->input('items'))) {
            $filteredItems = collect($this->input('items'))
                ->filter(function ($item): bool {
                    if (! is_array($item)) {
                        return false;
                    }

                    $name = trim((string) ($item['item_name'] ?? ''));
                    $qty = (int) ($item['quantity'] ?? 0);

                    return $name !== '' || $qty > 0;
                })
                ->values()
                ->all();

            $updates['items'] = $filteredItems;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isNewCustomer = $this->input('customer_mode') === 'new';
        $paymentOption = (string) $this->input('payment_option', 'later');

        return [
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'customer_id' => [
                Rule::requiredIf(! $isNewCustomer),
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],
            'new_customer_name' => [
                Rule::requiredIf($isNewCustomer),
                'nullable',
                'string',
                'max:120',
            ],
            'new_customer_phone' => [
                Rule::requiredIf($isNewCustomer),
                'nullable',
                'string',
                'regex:/^62[0-9]{8,14}$/',
            ],
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_option' => ['nullable', Rule::in(['later', 'full'])],
            'initial_payment_method' => [
                Rule::requiredIf($paymentOption === 'full'),
                'nullable',
                Rule::enum(PaymentMethod::class),
            ],
            'initial_payment_notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Silakan pilih pelanggan atau daftarkan pelanggan baru.',
            'new_customer_name.required' => 'Nama pelanggan baru wajib diisi.',
            'new_customer_phone.required' => 'Nomor WhatsApp pelanggan baru wajib diisi.',
            'new_customer_phone.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'service_id.required' => 'Silakan pilih layanan laundry.',
            'service_id.exists' => 'Layanan yang dipilih tidak aktif atau tidak tersedia.',
            'weight_kg.required' => 'Berat cucian wajib diisi.',
            'weight_kg.numeric' => 'Berat cucian harus berupa angka.',
            'weight_kg.min' => 'Berat cucian minimal 0,1 kg.',
            'items.*.item_name.required' => 'Nama jenis pakaian wajib diisi jika jumlah diisi.',
            'items.*.quantity.required' => 'Jumlah pakaian wajib diisi minimal 1.',
            'items.*.quantity.min' => 'Jumlah pakaian minimal 1 buah.',
            'initial_payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ];
    }
}
