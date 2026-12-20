<?php

namespace App\Support;

final class PhoneNormalizer
{
    public static function normalize(string $phone, string $defaultCountryCode = '963'): string
    {
        $cleaned = preg_replace('/[\s\-()]+/', '', trim($phone)) ?? '';

        if ($cleaned === '') {
            return '';
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '+')) {
            $digits = preg_replace('/\D+/', '', substr($cleaned, 1)) ?? '';

            return $digits === '' ? '' : '+' . $digits;
        }

        $digits = preg_replace('/\D+/', '', $cleaned) ?? '';

        if ($digits === '' || ! str_starts_with($digits, '0')) {
            return $digits;
        }

        return '+' . $defaultCountryCode . substr($digits, 1);
    }
}
