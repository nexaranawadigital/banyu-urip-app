<?php
declare(strict_types=1);

class WhatsAppHelper
{
    /**
     * Mengubah nomor HP lokal (08xx) menjadi format internasional WhatsApp (628xx)
     */
    public static function formatPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        return $digits;
    }

    /**
     * Membuat link WhatsApp berisi rincian Invoice / Tagihan / Kuitansi Lunas untuk Pelanggan
     */
    public static function buildInvoiceLink(PDO $pdo, array $order, float $paidAmount): string
    {
        $waDigits = self::formatPhone((string)($order['customer_wa'] ?? ''));
        if ($waDigits === '') {
            return '#';
        }

        $appName    = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
        $bankName   = Settings::get($pdo, 'bank_name', 'Bank BCA');
        $bankAcc    = Settings::get($pdo, 'bank_account_number', '-');
        $bankHolder = Settings::get($pdo, 'bank_account_holder', '-');
        $officialWa = Settings::get($pdo, 'official_whatsapp', '082110007896');

        $total     = (float)$order['total_amount'];
        $remaining = max(0, $total - $paidAmount);
        $invNumber = str_replace('ORD-', 'INV-', (string)$order['order_number']);

        if ($remaining <= 0) {
            $statusText = "LUNAS (Terima kasih atas pembayaran Anda)";
            $paymentInstruction = "Status pembayaran telah kami verifikasi LUNAS.";
        } else {
            $statusText = ($order['payment_status'] === 'overdue') ? "JATUH TEMPO" : "BELUM LUNAS";
            $paymentInstruction =
                "Silakan melakukan pembayaran sejumlah *" . Helper::rupiah($remaining) . "* melalui:\n" .
                "• Bank: *{$bankName}*\n" .
                "• No. Rekening: *{$bankAcc}*\n" .
                "• Atas Nama: *{$bankHolder}*\n" .
                "• Jatuh Tempo: *" . Helper::tanggalIndo($order['due_date']) . "*";
        }

        $message =
            "Halo *{$order['customer_name']}*,\n" .
            "Berikut rincian tagihan pengiriman air bersih dari *{$appName}*:\n\n" .
            "• No. Invoice: *{$invNumber}*\n" .
            "• No. Surat Jalan: {$order['delivery_note_number']}\n" .
            "• Tanggal Kirim: " . Helper::tanggalIndo($order['scheduled_date']) . "\n" .
            "• Volume: {$order['tank_count']} Tangki (" . number_format((int)$order['volume_liters'], 0, ',', '.') . " Liter)\n" .
            "• Total Tagihan: " . Helper::rupiah($total) . "\n" .
            "• Sudah Dibayar: " . Helper::rupiah($paidAmount) . "\n" .
            "• Sisa Tagihan: *" . Helper::rupiah($remaining) . "*\n" .
            "• Status: *{$statusText}*\n\n" .
            $paymentInstruction . "\n\n" .
            "Konfirmasi pembayaran ke WA Official: {$officialWa}";

        return 'https://wa.me/' . $waDigits . '?text=' . urlencode($message);
    }

    /**
     * Membuat link WhatsApp untuk mengirim Rekap Keuangan Harian ke Nomor WA Official (082110007896)
     */
    public static function buildDailyRecapLink(PDO $pdo, array $summary): string
    {
        $officialWa = Settings::get($pdo, 'official_whatsapp', '082110007896');
        $waDigits   = self::formatPhone($officialWa);
        $appName    = Settings::get($pdo, 'app_name', 'BANYU URIP APP');

        $message =
            "*LAPORAN KEUANGAN HARIAN — {$appName}*\n" .
            "Tanggal: " . Helper::tanggalIndo(date('Y-m-d')) . "\n\n" .
            "1. Uang Masuk Hari Ini: *" . Helper::rupiah($summary['today_income']) . "*\n" .
            "   - Tunai (Cash): " . Helper::rupiah($summary['today_cash']) . "\n" .
            "   - Transfer Bank: " . Helper::rupiah($summary['today_transfer']) . "\n" .
            "2. Omzet Bulan Ini: *" . Helper::rupiah($summary['month_income']) . "*\n" .
            "3. Total Piutang Aktif (B2B/B2C): *" . Helper::rupiah($summary['total_receivables']) . "*\n" .
            "4. Tagihan Jatuh Tempo (Overdue): *" . Helper::rupiah($summary['overdue_amount']) . "* ({$summary['overdue_count']} invoice)\n\n" .
            "Dikirim otomatis melalui sistem {$appName}.";

        return 'https://wa.me/' . $waDigits . '?text=' . urlencode($message);
    }
}