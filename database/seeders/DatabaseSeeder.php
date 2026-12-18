<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@diklaundry.local'],
            [
                'name' => 'Admin Dik-Laundry',
                'password' => 'password123',
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'staff@diklaundry.local'],
            [
                'name' => 'Staff Kasir',
                'password' => 'password123',
                'role' => UserRole::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $defaults = [
            ['key' => 'business_name', 'value' => 'Dik-Laundry', 'group' => 'general'],
            ['key' => 'business_phone', 'value' => '081234567890', 'group' => 'general'],
            ['key' => 'business_address', 'value' => 'Jl. Operasional No. 1', 'group' => 'general'],
            ['key' => 'pickup_reminder_days', 'value' => '3', 'group' => 'reminder'],
            ['key' => 'whatsapp_footer', 'value' => 'Terima kasih telah menggunakan layanan Dik-Laundry.', 'group' => 'whatsapp'],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'group' => $item['group']],
            );
        }

        Setting::clearCache();

        $this->call(ServiceSeeder::class);
    }
}
