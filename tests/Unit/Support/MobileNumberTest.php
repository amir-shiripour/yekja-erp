<?php

namespace Tests\Unit\Support;

use App\Support\MobileNumber;
use PHPUnit\Framework\TestCase;

class MobileNumberTest extends TestCase
{
    /** @dataProvider validMobileProvider */
    public function test_accepts_valid_domestic_mobile_formats(string $input, string $expectedNormalized): void
    {
        $this->assertTrue(MobileNumber::isMobile($input), "Expected valid: {$input}");
        $this->assertSame($expectedNormalized, MobileNumber::normalize($input));
    }

    public static function validMobileProvider(): array
    {
        return [
            'canonical local' => ['09123456789', '09123456789'],
            'omitted leading zero' => ['9123456789', '09123456789'],
            'plus 98' => ['+989123456789', '09123456789'],
            'bare 98' => ['989123456789', '09123456789'],
            '0098' => ['00989123456789', '09123456789'],
            'persian digits' => ['۰۹۱۲۳۴۵۶۷۸۹', '09123456789'],
            'arabic digits' => ['٠٩١٢٣٤٥٦٧٨٩', '09123456789'],
            'spaces and dashes' => ['0912 345-6789', '09123456789'],
            'parentheses and plus' => ['(+98) 912-345-6789', '09123456789'],
            'mci 090x prefix' => ['09011234567', '09011234567'],
            'shatel 0998 prefix' => ['09981234567', '09981234567'],
        ];
    }

    /** @dataProvider invalidMobileProvider */
    public function test_rejects_invalid_or_malformed_inputs(string $input): void
    {
        $this->assertFalse(MobileNumber::isMobile($input), "Expected invalid: {$input}");
    }

    public static function invalidMobileProvider(): array
    {
        return [
            'empty' => [''],
            'too short' => ['091234567'],
            'too long' => ['091234567890'],
            'ten digits with zero' => ['0912345678'],
            'landline tehran' => ['02112345678'],
            'invalid 08 mobile prefix' => ['08123456789'],
            'starts with 08 after 98' => ['+9809123456789'],
            'letters prefix' => ['abc09123456789'],
            'letters suffix' => ['09123456789xyz'],
            'letters inside' => ['0912abc3456789'],
            'email starting with digits' => ['09123456789@example.com'],
            'stray plus inside' => ['09+123456789'],
            'symbols' => ['0912#3456789'],
        ];
    }

    public function test_storage_variants_and_mask_only_for_valid_mobile(): void
    {
        $this->assertSame(
            ['09123456789', '+989123456789', '989123456789', '9123456789'],
            MobileNumber::storageVariants('0912 345 6789')
        );
        $this->assertSame([], MobileNumber::storageVariants('abc09123456789'));
        $this->assertSame('0912***6789', MobileNumber::mask('+98 912 345 6789'));
        $this->assertSame('', MobileNumber::mask('02112345678'));
    }

    public function test_looks_like_phone_distinguishes_phone_from_username_or_email(): void
    {
        $this->assertTrue(MobileNumber::looksLikePhone('۰۹۱۲-۳۴۵'));
        $this->assertTrue(MobileNumber::looksLikePhone('+98 (912) 345-6789'));
        $this->assertFalse(MobileNumber::looksLikePhone('0912@example.com'));
        $this->assertFalse(MobileNumber::looksLikePhone('username'));
        $this->assertFalse(MobileNumber::looksLikePhone(''));
    }
}
