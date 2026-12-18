<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        if (Order::query()->where('order_number', 'like', 'DIK-DEMO-%')->exists()) {
            $this->command?->info('Data dummy sudah pernah di-seed sebelumnya.');

            return;
        }

        $admin = User::query()->where('email', 'admin@diklaundry.local')->firstOrFail();
        $staff1 = User::query()->where('email', 'staff@diklaundry.local')->firstOrFail();
        $staff2 = User::query()->updateOrCreate(
            ['email' => 'rina@diklaundry.local'],
            [
                'name' => 'Rina Produksi',
                'password' => 'password123',
                'role' => UserRole::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $services = Service::query()->with('statusSteps')->get()->keyBy('slug');
        $cuciKering = $services['cuci-kering'];
        $cuciLipat = $services['cuci-kering-lipat'];
        $cuciSetrika = $services['cuci-kering-setrika'];

        $customerSpecs = [
            ['name' => 'Ibu Sari Wulandari', 'phone' => '6281234561001'],
            ['name' => 'Pak Hendra Wijaya', 'phone' => '6281234561002'],
            ['name' => 'Mbak Nadia Putri', 'phone' => '6281234561003'],
            ['name' => 'Pak Budi Santoso', 'phone' => '6281234561004'],
            ['name' => 'Ibu Ratna Dewi', 'phone' => '6281234561005'],
            ['name' => 'Mas Dimas Pratama', 'phone' => '6281234561006'],
            ['name' => 'Ibu Melati Kusuma', 'phone' => '6281234561007'],
            ['name' => 'Pak Arif Rahman', 'phone' => '6281234561008'],
            ['name' => 'Mbak Citra Lestari', 'phone' => '6281234561009'],
            ['name' => 'Pak Fajar Nugroho', 'phone' => '6281234561010'],
        ];

        $customers = [];
        foreach ($customerSpecs as $spec) {
            $customers[] = Customer::query()->firstOrCreate(
                ['phone' => $spec['phone']],
                [
                    'name' => $spec['name'],
                    'created_by' => $staff1->id,
                ],
            );
        }

        $now = CarbonImmutable::now('Asia/Jakarta');

        // Scenarios spanning last 6 days up to today
        $scenarios = [
            // 6 days ago — Completed & Paid
            [
                'code' => '001', 'customer' => 0, 'service' => $cuciSetrika, 'weight' => 4.5,
                'days_ago' => 6, 'target_step_index' => 'completed', 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Cash, 'ratio' => 1.0, 'paid_days_ago' => 6, 'receiver' => $staff1]],
                'items' => [['Kemeja', 4], ['Celana', 3], ['Kaos', 5]],
                'notes' => 'Lipat rapi untuk baju kerja.',
            ],
            [
                'code' => '002', 'customer' => 1, 'service' => $cuciLipat, 'weight' => 6.0,
                'days_ago' => 6, 'target_step_index' => 'completed', 'actor' => $staff2,
                'payments' => [['method' => PaymentMethod::Qris, 'ratio' => 1.0, 'paid_days_ago' => 6, 'receiver' => $staff2]],
                'items' => [['Kaos', 8], ['Handuk', 2]],
            ],
            // 5 days ago — Completed & Paid + 1 Overdue ReadyForPickup (5 days waiting!)
            [
                'code' => '003', 'customer' => 2, 'service' => $cuciSetrika, 'weight' => 3.5,
                'days_ago' => 5, 'target_step_index' => 'completed', 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::BankTransfer, 'ratio' => 1.0, 'paid_days_ago' => 5, 'receiver' => $staff1]],
                'items' => [['Kemeja', 3], ['Jaket', 1]],
            ],
            [
                'code' => '004', 'customer' => 3, 'service' => $cuciKering, 'weight' => 5.0,
                'days_ago' => 5, 'target_step_index' => 'ready_for_pickup', 'ready_days_ago' => 5, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Qris, 'amount' => 10000, 'paid_days_ago' => 5, 'receiver' => $staff1]],
                'items' => [['Kaos', 6], ['Celana', 4]],
                'notes' => 'Pelanggan minta dihubungi saat siap.',
            ],
            // 4 days ago — Completed & Paid + 1 Overdue ReadyForPickup (4 days waiting, unpaid!)
            [
                'code' => '005', 'customer' => 4, 'service' => $cuciSetrika, 'weight' => 5.5,
                'days_ago' => 4, 'target_step_index' => 'completed', 'actor' => $staff2,
                'payments' => [
                    ['method' => PaymentMethod::Qris, 'amount' => 15000, 'paid_days_ago' => 4, 'receiver' => $staff2],
                    ['method' => PaymentMethod::Cash, 'ratio' => 'remaining', 'paid_days_ago' => 3, 'receiver' => $staff1],
                ],
                'items' => [['Sprei', 2], ['Kemeja', 4], ['Kaos', 3]],
            ],
            [
                'code' => '006', 'customer' => 5, 'service' => $cuciSetrika, 'weight' => 4.0,
                'days_ago' => 4, 'target_step_index' => 'ready_for_pickup', 'ready_days_ago' => 4, 'actor' => $staff1,
                'payments' => [],
                'items' => [['Kemeja', 5], ['Celana', 2]],
                'notes' => 'Noda kopi di salah satu kemeja putih.',
            ],
            // 3 days ago — Completed & Paid
            [
                'code' => '007', 'customer' => 6, 'service' => $cuciLipat, 'weight' => 7.0,
                'days_ago' => 3, 'target_step_index' => 'completed', 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::BankTransfer, 'ratio' => 1.0, 'paid_days_ago' => 3, 'receiver' => $staff1]],
                'items' => [['Sprei', 3], ['Handuk', 4]],
            ],
            [
                'code' => '008', 'customer' => 7, 'service' => $cuciKering, 'weight' => 4.5,
                'days_ago' => 3, 'target_step_index' => 'completed', 'actor' => $staff2,
                'payments' => [['method' => PaymentMethod::Cash, 'ratio' => 1.0, 'paid_days_ago' => 2, 'receiver' => $staff2]],
                'items' => [['Kaos', 9]],
            ],
            // 2 days ago — Completed & Paid
            [
                'code' => '009', 'customer' => 8, 'service' => $cuciSetrika, 'weight' => 6.0,
                'days_ago' => 2, 'target_step_index' => 'completed', 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Qris, 'ratio' => 1.0, 'paid_days_ago' => 2, 'receiver' => $staff1]],
                'items' => [['Kemeja', 6], ['Celana', 4], ['Jaket', 1]],
            ],
            [
                'code' => '010', 'customer' => 9, 'service' => $cuciLipat, 'weight' => 3.5,
                'days_ago' => 2, 'target_step_index' => 'completed', 'actor' => $staff2,
                'payments' => [['method' => PaymentMethod::Cash, 'ratio' => 1.0, 'paid_days_ago' => 1, 'receiver' => $staff1]],
                'items' => [['Kaos', 5], ['Celana', 2]],
            ],
            // 1 day ago — Ready for Pickup & In Process (paid yesterday & today)
            [
                'code' => '011', 'customer' => 0, 'service' => $cuciSetrika, 'weight' => 4.0,
                'days_ago' => 1, 'target_step_index' => 'ready_for_pickup', 'ready_days_ago' => 0, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Qris, 'ratio' => 1.0, 'paid_days_ago' => 1, 'receiver' => $staff1]],
                'items' => [['Kemeja', 4], ['Celana', 2]],
            ],
            [
                'code' => '012', 'customer' => 1, 'service' => $cuciSetrika, 'weight' => 5.0,
                'days_ago' => 1, 'target_step_index' => 'ready_for_pickup', 'ready_days_ago' => 0, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Cash, 'amount' => 15000, 'paid_days_ago' => 1, 'receiver' => $staff1]],
                'items' => [['Kaos', 7], ['Jaket', 2]],
                'notes' => 'Sisa bayar saat pengambilan sore.',
            ],
            [
                'code' => '013', 'customer' => 2, 'service' => $cuciLipat, 'weight' => 4.5,
                'days_ago' => 1, 'target_step_index' => 3, 'actor' => $staff2,
                'payments' => [['method' => PaymentMethod::BankTransfer, 'ratio' => 1.0, 'paid_days_ago' => 1, 'receiver' => $staff2]],
                'items' => [['Kaos', 6], ['Handuk', 2]],
            ],
            // TODAY — Rich mix for Today's Dashboard, Cashflow, and Staff Active Queue
            [
                'code' => '014', 'customer' => 4, 'service' => $cuciSetrika, 'weight' => 5.0,
                'days_ago' => 0, 'target_step_index' => 'completed', 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Qris, 'ratio' => 1.0, 'paid_days_ago' => 0, 'receiver' => $staff1]],
                'items' => [['Kemeja', 5], ['Celana', 3]],
            ],
            [
                'code' => '015', 'customer' => 6, 'service' => $cuciKering, 'weight' => 6.0,
                'days_ago' => 0, 'target_step_index' => 2, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Cash, 'ratio' => 1.0, 'paid_days_ago' => 0, 'receiver' => $staff1]],
                'items' => [['Kaos', 10], ['Celana', 4]],
            ],
            [
                'code' => '016', 'customer' => 7, 'service' => $cuciSetrika, 'weight' => 3.5,
                'days_ago' => 0, 'target_step_index' => 1, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::BankTransfer, 'ratio' => 1.0, 'paid_days_ago' => 0, 'receiver' => $staff1]],
                'items' => [['Kemeja', 3], ['Celana', 2]],
                'notes' => 'Pisahkan pakaian putih.',
            ],
            [
                'code' => '017', 'customer' => 8, 'service' => $cuciLipat, 'weight' => 4.0,
                'days_ago' => 0, 'target_step_index' => 0, 'actor' => $staff1,
                'payments' => [['method' => PaymentMethod::Cash, 'amount' => 10000, 'paid_days_ago' => 0, 'receiver' => $staff1]],
                'items' => [['Kaos', 6], ['Handuk', 1]],
            ],
            [
                'code' => '018', 'customer' => 9, 'service' => $cuciSetrika, 'weight' => 2.5,
                'days_ago' => 0, 'target_step_index' => 0, 'actor' => $staff2,
                'payments' => [],
                'items' => [['Kemeja', 2], ['Kaos', 3]],
                'notes' => 'Bayar saat pengambilan.',
            ],
        ];

        $payCounter = 1;

        DB::transaction(function () use ($scenarios, $customers, $now, &$payCounter): void {
            foreach ($scenarios as $s) {
                $customer = $customers[$s['customer']];
                /** @var Service $service */
                $service = $s['service'];
                $steps = $service->statusSteps->values();
                $actor = $s['actor'];

                $receivedAt = $now->subDays($s['days_ago'])->setTime(9 + ((int) $s['code'] % 6), 15);
                $estimatedFinishAt = $receivedAt->addHours((int) $service->estimated_duration_hours);

                $weight = (float) $s['weight'];
                $pricePerKg = (float) $service->price_per_kg;
                $totalAmount = round($weight * $pricePerKg, 2);

                // Resolve target step
                if ($s['target_step_index'] === 'completed') {
                    $targetStep = $steps->firstWhere('step_key', StatusStepKey::Completed);
                } elseif ($s['target_step_index'] === 'ready_for_pickup') {
                    $targetStep = $steps->firstWhere('step_key', StatusStepKey::ReadyForPickup);
                } else {
                    $targetStep = $steps->get((int) $s['target_step_index']) ?? $steps->first();
                }

                $readyAt = null;
                $completedAt = null;

                if ($targetStep->step_key === StatusStepKey::ReadyForPickup) {
                    $readyDaysAgo = $s['ready_days_ago'] ?? $s['days_ago'];
                    $readyAt = $now->subDays($readyDaysAgo)->setTime(15, 0);
                } elseif ($targetStep->step_key === StatusStepKey::Completed) {
                    $readyAt = $receivedAt->addHours(18);
                    $completedAt = $receivedAt->addHours(22);
                    if ($completedAt->greaterThan($now)) {
                        $readyAt = $now->subHours(2);
                        $completedAt = $now->subMinutes(30);
                    }
                }

                $order = Order::query()->create([
                    'order_number' => 'DIK-DEMO-'.$s['code'],
                    'tracking_token' => bin2hex(random_bytes(20)),
                    'customer_id' => $customer->id,
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->name,
                    'price_per_kg_snapshot' => $pricePerKg,
                    'estimated_duration_hours_snapshot' => (int) $service->estimated_duration_hours,
                    'weight_kg' => $weight,
                    'total_amount' => $totalAmount,
                    'paid_amount' => 0,
                    'remaining_amount' => $totalAmount,
                    'payment_status' => PaymentStatus::Unpaid,
                    'current_status_step_id' => $targetStep->id,
                    'current_status_name' => $targetStep->name,
                    'current_status_key' => $targetStep->step_key,
                    'notes' => $s['notes'] ?? null,
                    'received_at' => $receivedAt,
                    'estimated_finish_at' => $estimatedFinishAt,
                    'ready_for_pickup_at' => $readyAt,
                    'completed_at' => $completedAt,
                    'created_by' => $actor->id,
                    'created_at' => $receivedAt,
                    'updated_at' => $completedAt ?? $readyAt ?? $receivedAt,
                ]);

                // Items
                foreach ($s['items'] as [$itemName, $qty]) {
                    $order->items()->create([
                        'item_name' => $itemName,
                        'quantity' => $qty,
                    ]);
                }

                // Status Histories up to target step
                $previousName = null;
                foreach ($steps as $idx => $step) {
                    if ($step->sort_order > $targetStep->sort_order) {
                        break;
                    }

                    $changedAt = $receivedAt->addHours($idx * 3);
                    if ($step->step_key === StatusStepKey::ReadyForPickup && $readyAt) {
                        $changedAt = $readyAt;
                    } elseif ($step->step_key === StatusStepKey::Completed && $completedAt) {
                        $changedAt = $completedAt;
                    } elseif ($changedAt->greaterThan($now)) {
                        $changedAt = $now->subMinutes(max(5, 60 - ($idx * 10)));
                    }

                    $order->statusHistories()->create([
                        'service_status_step_id' => $step->id,
                        'from_status_name' => $previousName,
                        'to_status_name' => $step->name,
                        'to_status_key' => $step->step_key,
                        'changed_by' => $actor->id,
                        'notes' => $previousName === null ? 'Pesanan diterima.' : null,
                        'changed_at' => $changedAt,
                    ]);

                    $previousName = $step->name;
                }

                // Payments
                $paidSum = 0.0;
                foreach ($s['payments'] as $p) {
                    if (isset($p['amount'])) {
                        $amount = (float) $p['amount'];
                    } elseif (($p['ratio'] ?? null) === 'remaining') {
                        $amount = round($totalAmount - $paidSum, 2);
                    } else {
                        $amount = round($totalAmount * (float) ($p['ratio'] ?? 1.0), 2);
                    }

                    if ($amount <= 0) {
                        continue;
                    }

                    $paidAt = $now->subDays($p['paid_days_ago'])->setTime(10 + ($payCounter % 6), 20);
                    if ($paidAt->greaterThan($now)) {
                        $paidAt = $now->subMinutes(20 + ($payCounter % 30));
                    }

                    $trxNumber = 'PAY-DEMO-'.str_pad((string) $payCounter++, 4, '0', STR_PAD_LEFT);
                    /** @var User $receiver */
                    $receiver = $p['receiver'];

                    OrderPayment::query()->create([
                        'transaction_number' => $trxNumber,
                        'order_id' => $order->id,
                        'amount' => $amount,
                        'payment_method' => $p['method'],
                        'paid_at' => $paidAt,
                        'received_by' => $receiver->id,
                        'notes' => $amount < $totalAmount ? 'Pembayaran DP / sebagian' : 'Pembayaran lunas',
                        'status' => PaymentRecordStatus::Valid,
                        'created_at' => $paidAt,
                        'updated_at' => $paidAt,
                    ]);

                    $paidSum = round($paidSum + $amount, 2);

                    ActivityLog::query()->create([
                        'user_id' => $receiver->id,
                        'action' => 'payment.recorded',
                        'subject_type' => Order::class,
                        'subject_id' => $order->id,
                        'description' => "Mencatat pembayaran {$trxNumber} sebesar Rp".number_format($amount, 0, ',', '.')." ({$p['method']->label()}) untuk nota {$order->order_number}.",
                        'created_at' => $paidAt,
                    ]);
                }

                $remaining = round(max(0, $totalAmount - $paidSum), 2);
                $paymentStatus = match (true) {
                    $paidSum <= 0 => PaymentStatus::Unpaid,
                    $remaining <= 0 => PaymentStatus::Paid,
                    default => PaymentStatus::Partial,
                };

                $order->update([
                    'paid_amount' => $paidSum,
                    'remaining_amount' => $remaining,
                    'payment_status' => $paymentStatus,
                ]);

                ActivityLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'order.created',
                    'subject_type' => Order::class,
                    'subject_id' => $order->id,
                    'description' => "Membuat pesanan {$order->order_number} untuk {$customer->name} ({$service->name}, {$order->formatted_weight} kg).",
                    'created_at' => $receivedAt,
                ]);
            }
        });

        $this->command?->info('Data dummy operasional & keuangan berhasil ditambahkan!');
    }
}
