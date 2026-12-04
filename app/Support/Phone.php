<?php

namespace App\Support;

class Phone
{
    /**
     * Ubah nomor HP ke format internasional tanpa "+" (contoh: 6281234567890).
     * Format ini yang dipakai untuk kirim WhatsApp.
     *   08123...   -> 628123...
     *   +628123... -> 628123...
     *   628123...  -> 628123...
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        // buang spasi, strip, titik, tanda kurung, dan "+"
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }

    /** Aturan validasi nomor WA Indonesia: 08xx / 628xx / +628xx, total 10-15 digit */
    public static function rule(): string
    {
        return 'regex:/^(\+62|62|0)8[0-9]{7,12}$/';
    }
}