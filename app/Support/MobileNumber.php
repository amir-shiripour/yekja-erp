<?php

namespace App\Support;

/**
 * Single place to read and normalize Iranian domestic mobile numbers.
 *
 * Canonical local form is 09XXXXXXXXX (11 ASCII digits starting with 09).
 * Normalization accepts Persian/Arabic digits and formatting separators
 * (spaces, dashes, parentheses) plus +98 / 0098 / 98 / leading-zero-omitted forms.
 * Letters and stray symbols are NOT stripped, so they cannot slip past validation.
 */
class MobileNumber
{
    /** Anchored, linear-time local mobile pattern (after normalize()). */
    public const LOCAL_PATTERN = '/^09\d{9}$/';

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

        // Remove only common phone formatting separators, never arbitrary text.
        $clean = (string) preg_replace('/[\s\-()]+/', '', self::toEnglish($value));

        if (str_starts_with($clean, '+')) {
            $clean = substr($clean, 1);
        }
        if (str_starts_with($clean, '00')) {
            $clean = substr($clean, 2);
        }

        if (strlen($clean) === 12 && str_starts_with($clean, '98')) {
            return '0' . substr($clean, 2);
        }

        if (strlen($clean) === 10 && str_starts_with($clean, '9')) {
            return '0' . $clean;
        }

        return $clean;
    }

    public static function isMobile(?string $value): bool
    {
        return preg_match(self::LOCAL_PATTERN, self::normalize($value)) === 1;
    }

    /**
     * Whether a raw input looks like a phone number (digits, +, separators)
     * rather than an email or text username.
     */
    public static function looksLikePhone(?string $value): bool
    {
        $value = trim(self::toEnglish($value));

        return $value !== '' && (bool) preg_match('/^[+0-9\s\-()]+$/', $value);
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
        if (!self::isMobile($value)) {
            return '';
        }

        $mobile = self::normalize($value);

        return substr($mobile, 0, 4) . '***' . substr($mobile, -4);
    }
}
