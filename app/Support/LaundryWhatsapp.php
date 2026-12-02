<?php

namespace App\Support;

use App\Models\LaundryMerchantSetting;
use App\Models\LaundryOrder;
use Carbon\Carbon;

class LaundryWhatsapp
{
    public const TYPE_DEFAULT   = 'default';
    public const TYPE_PAID      = 'paid';
    public const TYPE_READY     = 'ready';
    public const TYPE_COMPLETED = 'completed';

    public static function normalizePhone(?string $rawPhone): ?string
    {
        if (!$rawPhone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $rawPhone);
        if (!$digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    public static function buildMessage(LaundryOrder $order, string $type = self::TYPE_DEFAULT): string
    {
        $order->loadMissing(['items.service', 'promo']);
        $setting   = LaundryMerchantSetting::where('user_id', $order->user_id)->first();
        $storeName = $setting?->store_name ?: 'CLEAN LAB👟';

        $items      = $order->items ?? collect();
        $earliestIn = $items->min('date_in');
        $latestDone = $items->max('date_estimated_done');
        $dateIn     = $earliestIn ? Carbon::parse($earliestIn)->translatedFormat('d F Y') : '-';
        $estDone    = $latestDone ? Carbon::parse($latestDone)->translatedFormat('d F Y') : '-';

        $paymentLabel = $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM LUNAS';
        $statusLabel  = strtoupper((string) $order->status);

        $itemLines   = self::buildItemLines($order);
        $promoLine   = self::buildPromoLine($order);
        $totalLine   = self::buildTotalLine($order);
        $trackingUrl = route('laundry.public.track', $order->tracking_code);

        if ($type === self::TYPE_PAID) {
            $header = "{$storeName}\n";

            return $header
                . "\nHalo Ka {$order->customer_name},\n"
                . "Terima kasih! Pembayaran untuk pesanan laundry Kakak *sudah kami terima (LUNAS)* ✅\n\n"
                . "• No. Nota: #{$order->order_code}\n"
                . "• Tgl Terima: {$dateIn}\n"
                . "• Estimasi Selesai: {$estDone}\n\n"
                . "*Detail Pesanan:*\n"
                . $itemLines
                . $promoLine
                . "• Total Tagihan: {$totalLine}\n"
                . "• Status Pembayaran: *LUNAS* ✅\n"
                . "• Status Pesanan: *{$statusLabel}*\n\n"
                . "🔍 Cek status pesanan Kakak di sini:\n{$trackingUrl}";
        }

        if ($type === self::TYPE_READY) {
            $readyIntro = $order->delivery_type === 'delivery'
                ? "Kabar baik! Pesanan laundry Kakak *sudah selesai dikerjakan dan siap untuk diantar* 🎉"
                : "Kabar baik! Pesanan laundry Kakak *sudah selesai dikerjakan dan sudah bisa dijemput/diambil* di toko kami 🎉";

            $extraInfo = '';
            if ($order->delivery_type !== 'delivery' && $setting?->store_address) {
                $extraInfo .= "\n📍 Lokasi Pengambilan:\n{$setting->store_address}\n";
            }
            if ($order->payment_status !== 'paid' && $setting?->payment_notes) {
                $extraInfo .= "\n💳 Info Pembayaran:\n{$setting->payment_notes}\n";
            }

            return "{$storeName}\n\n"
                . "Halo Ka {$order->customer_name},\n"
                . "{$readyIntro}\n\n"
                . "• No. Nota: #{$order->order_code}\n\n"
                . "*Detail Pesanan:*\n"
                . $itemLines
                . $promoLine
                . "• Total Tagihan: {$totalLine}\n"
                . "• Status Pembayaran: *{$paymentLabel}*\n"
                . "• Status Pesanan: *READY (SIAP DIJEMPUT)*\n"
                . $extraInfo
                . "\n🔍 Cek detail pesanan Kakak di sini:\n{$trackingUrl}";
        }

        if ($type === self::TYPE_COMPLETED) {
            return "{$storeName}\n\n"
                . "Halo Ka {$order->customer_name},\n"
                . "*Terima kasih banyak sudah menggunakan layanan kami!* 🙏✨\n"
                . "Semoga hasil pengerjaan di {$storeName} memuaskan dan barang kesayangan Kakak kembali bersih & nyaman dipakai.\n\n"
                . "• No. Nota: #{$order->order_code}\n\n"
                . "*Ringkasan Pesanan:*\n"
                . $itemLines
                . $promoLine
                . "• Total Tagihan: {$totalLine}\n"
                . "• Status Pembayaran: *{$paymentLabel}*\n"
                . "• Status Pesanan: *COMPLETED (SELESAI)* ✅\n\n"
                . "Sampai jumpa lagi di pesanan berikutnya ya Ka! 😊";
        }

        // Default general order detail message
        $header = "{$storeName}\n";
        if ($setting && $setting->payment_notes) {
            $header .= $setting->payment_notes . "\n";
        }

        return $header
            . "\nHalo Ka {$order->customer_name},\n"
            . "Berikut adalah detail pesanan laundry Kakak di tempat kami:\n"
            . "• No. Nota: #{$order->order_code}\n"
            . "• Tgl Terima: {$dateIn}\n"
            . "• Estimasi Selesai: {$estDone}\n\n"
            . "*Detail Pesanan:*\n"
            . $itemLines
            . $promoLine
            . "• Total Tagihan: {$totalLine}\n"
            . "• Status Pembayaran: *[{$paymentLabel}]*\n"
            . "• Status Pesanan: *[{$statusLabel}]*\n\n"
            . "🔍 Cek status pesanan Kakak di sini:\n{$trackingUrl}";
    }

    public static function buildUrl(LaundryOrder $order, string $type = self::TYPE_DEFAULT): ?string
    {
        $phone = self::normalizePhone($order->customer_phone);
        if (!$phone) {
            return null;
        }

        $text = self::buildMessage($order, $type);

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
    }

    private static function formatRp(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private static function buildItemLines(LaundryOrder $order): string
    {
        $lines = '';
        foreach ($order->items as $item) {
            $qty       = (float) ($item->qty ?? 1);
            $qtyLabel  = ($qty == (int) $qty) ? (int) $qty : number_format($qty, 2);
            $name      = $item->service_name_snapshot;
            $treatment = $item->treatment ? ' (' . $item->treatment . ')' : '';

            $original   = (float) $item->item_subtotal;
            $finalPrice = $item->is_free ? 0.0 : (float) $item->final_price;

            if ($item->is_free) {
                $priceText = '~' . self::formatRp($original) . '~ *GRATIS*';
            } elseif ($finalPrice < $original) {
                $priceText = '~' . self::formatRp($original) . '~ *' . self::formatRp($finalPrice) . '*';
            } else {
                $priceText = self::formatRp($finalPrice);
            }

            $lines .= "• {$qtyLabel}x {$name}{$treatment} - {$priceText}\n";
        }

        return $lines;
    }

    private static function buildPromoLine(LaundryOrder $order): string
    {
        $discount = (float) $order->discount_amount;
        $promo    = $order->promo;

        if (!$promo && $discount <= 0) {
            return '';
        }

        if ($promo) {
            $detail = '';
            if ($promo->type === 'percentage' && (float) $promo->discount_percent > 0) {
                $pct    = rtrim(rtrim(number_format((float) $promo->discount_percent, 2, '.', ''), '0'), '.');
                $detail = "Diskon {$pct}%";
            } elseif ($promo->type === 'accumulative' && $promo->buy_quantity > 0) {
                $detail = "Beli {$promo->buy_quantity} Gratis {$promo->free_quantity}";
            }

            $infoParts = array_filter([
                $detail,
                $discount > 0 ? 'Hemat ' . self::formatRp($discount) : null,
            ]);
            $suffix = !empty($infoParts) ? ' (' . implode(' / ', $infoParts) . ')' : '';

            return "• Promo: *{$promo->name}*{$suffix}\n";
        }

        return '• Diskon: -' . self::formatRp($discount) . "\n";
    }

    private static function buildTotalLine(LaundryOrder $order): string
    {
        $subtotal = (float) $order->subtotal;
        $total    = (float) $order->total_amount;
        $discount = (float) $order->discount_amount;

        if ($discount > 0 && $subtotal > $total) {
            return '~' . self::formatRp($subtotal) . '~ *' . self::formatRp($total) . '*';
        }

        return '*' . self::formatRp($total) . '*';
    }
}
