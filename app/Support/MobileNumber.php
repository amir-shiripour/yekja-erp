<?php

namespace App\Support;

/**
 * Single place to read and normalize Iranian mobile numbers.
 *
 * Stored numbers use the local 09XXXXXXXXX form. This helper accepts spaces,
 * dashes, Persian digits and the +98 / 0098 prefixes.
 */
class MobileNumber
{
    public static function toEnglish(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($arabic, $english, str_replace($persian, $english, $value));
    }

    public static function normalize(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $digits = (string) preg_replace('/\D/', '', self::toEnglish($value));

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public static function isMobile(?string $value): bool
    {
        return (bool) preg_match('/^09\d{9}$/', self::normalize($value));
    }

    /**
     * Common ways a stored number may look when it was written by older code.
     * Used to find a legacy row without rewriting the whole table.
     *
     * @return array<int, string>
     */
    public static function storageVariants(?string $value): array
    {
        $mobile = self::normalize($value);

        if (!self::isMobile($mobile)) {
            return [];
        }

        $withoutZero = substr($mobile, 1);

        return array_values(array_unique([
            $mobile,
            '+98' . $withoutZero,
            '98' . $withoutZero,
            $withoutZero,
        ]));
    }

    public static function mask(?string $value): string
    {
        $mobile = self::normalize($value);

        if (strlen($mobile) !== 11) {
            return '';
        }

        return substr($mobile, 0, 4) . '***' . substr($mobile, -4);
    }
}
