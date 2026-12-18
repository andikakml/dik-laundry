<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Setting;

class WhatsAppService
{
    public function buildReceiptMessage(Order $order): string
    {
        $order->loadMissing('customer');

        $businessName = Setting::getValue('business_name', 'Dik-Laundry');
        $footer = Setting::getValue('whatsapp_footer', 'Terima kasih.');

        $price = number_format((float) $order->price_per_kg_snapshot, 0, ',', '.');
        $total = number_format((float) $order->total_amount, 0, ',', '.');

        $paymentStatusLine = $order->payment_status === PaymentStatus::Paid
            ? 'Status Pembayaran: Lunas'
            : 'Status Pembayaran: Belum Lunas (Bayar Saat Pengambilan)';

        $lines = [
            "Halo, Bapak/Ibu {$order->customer->name}.",
            '',
            "NOTA LAUNDRY — {$businessName}",
            "No. Nota: {$order->order_number}",
            "Layanan: {$order->service_name_snapshot}",
            "Berat: {$order->formatted_weight} Kg (Rp{$price}/Kg)",
            "Total: Rp{$total}",
            $paymentStatusLine,
            '',
            'Pantau status cucian Anda:',
            $order->tracking_url,
            '',
            $footer,
        ];

        return implode("\n", $lines);
    }

    public function buildReceiptUrl(Order $order): string
    {
        $order->loadMissing('customer');

        return $this->buildClickToChatUrl($order->customer->phone, $this->buildReceiptMessage($order));
    }

    public function buildReadyForPickupMessage(Order $order): string
    {
        $order->loadMissing('customer');

        $businessName = Setting::getValue('business_name', 'Dik-Laundry');
        $total = number_format((float) $order->total_amount, 0, ',', '.');
        $paid = number_format((float) $order->paid_amount, 0, ',', '.');
        $remaining = number_format((float) $order->remaining_amount, 0, ',', '.');

        return implode("\n", [
            "Halo, Bapak/Ibu {$order->customer->name}.",
            '',
            "Cucian Anda dengan nomor nota {$order->order_number} sudah selesai diproses dan siap diambil di {$businessName}.",
            '',
            "Total tagihan: Rp{$total}.",
            "Sudah dibayar: Rp{$paid}.",
            "Sisa pembayaran: Rp{$remaining}.",
            '',
            'Terima kasih.',
        ]);
    }

    public function buildReadyForPickupUrl(Order $order): string
    {
        $order->loadMissing('customer');

        return $this->buildClickToChatUrl($order->customer->phone, $this->buildReadyForPickupMessage($order));
    }

    public function buildPickupReminderMessage(Order $order, int $waitingDays): string
    {
        $order->loadMissing('customer');

        $businessName = Setting::getValue('business_name', 'Dik-Laundry');
        $total = number_format((float) $order->total_amount, 0, ',', '.');
        $remaining = number_format((float) $order->remaining_amount, 0, ',', '.');
        $readyDate = $order->ready_for_pickup_at?->translatedFormat('d M Y') ?? '-';

        return implode("\n", [
            "Halo, Bapak/Ibu {$order->customer->name}.",
            '',
            "Mengingatkan bahwa cucian Anda dengan nomor nota {$order->order_number} sudah siap diambil sejak {$readyDate} ({$waitingDays} hari yang lalu) di {$businessName}.",
            '',
            "Total tagihan: Rp{$total}.",
            "Sisa pembayaran: Rp{$remaining}.",
            '',
            'Silakan diambil pada jam operasional kami. Terima kasih.',
        ]);
    }

    public function buildPickupReminderUrl(Order $order, int $waitingDays): string
    {
        $order->loadMissing('customer');

        return $this->buildClickToChatUrl($order->customer->phone, $this->buildPickupReminderMessage($order, $waitingDays));
    }

    public function buildCompletedMessage(Order $order): string
    {
        $order->loadMissing('customer');

        $businessName = Setting::getValue('business_name', 'Dik-Laundry');
        $footer = Setting::getValue('whatsapp_footer', 'Terima kasih telah menggunakan layanan kami.');
        $total = number_format((float) $order->total_amount, 0, ',', '.');
        $paid = number_format((float) $order->paid_amount, 0, ',', '.');
        $remaining = number_format((float) $order->remaining_amount, 0, ',', '.');
        $completedDate = ($order->completed_at ?? now())->translatedFormat('d M Y, H:i').' WIB';

        $paymentLine = $order->payment_status === PaymentStatus::Paid
            ? "Status Pembayaran: Lunas (Rp{$paid})"
            : "Status Pembayaran: {$order->payment_status->label()} (Sisa Rp{$remaining})";

        return implode("\n", [
            "Halo, Bapak/Ibu {$order->customer->name}.",
            '',
            "Terima kasih! Cucian Anda dengan nomor nota {$order->order_number} telah berhasil diambil di {$businessName}.",
            '',
            "Layanan: {$order->service_name_snapshot} ({$order->formatted_weight} Kg)",
            "Total Tagihan: Rp{$total}",
            $paymentLine,
            "Waktu Pengambilan: {$completedDate}",
            '',
            'Semoga cuciannya bersih, wangi, dan memuaskan. Kami tunggu kedatangan Anda kembali!',
            '',
            $footer,
        ]);
    }

    public function buildCompletedUrl(Order $order): string
    {
        $order->loadMissing('customer');

        return $this->buildClickToChatUrl($order->customer->phone, $this->buildCompletedMessage($order));
    }

    public function buildClickToChatUrl(string $normalizedPhone, string $message): string
    {
        $phone = CustomerService::normalizePhone($normalizedPhone);

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }
}
