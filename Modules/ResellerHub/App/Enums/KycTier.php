<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Enums;

// shortcut: fixed 3 tiers via KycTier enum; upgrade to DB table only if resellers need arbitrary custom tier counts.
enum KycTier: int
{
    case None = 0;
    case Basic = 1;
    case Business = 2;
    case Enterprise = 3;

    public function label(): string
    {
        return match ($this) {
            self::None => 'احراز نشده (سطح ۰)',
            self::Basic => 'احراز پایه (سطح ۱)',
            self::Business => 'احراز کسب‌وکار (سطح ۲)',
            self::Enterprise => 'احراز حقوقی / پیشرفته (سطح ۳)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::None => 'سطح ۰',
            self::Basic => 'سطح ۱',
            self::Business => 'سطح ۲',
            self::Enterprise => 'سطح ۳',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::None => 'دسترسی پایه به CRM و روش‌های پرداخت حضوری.',
            self::Basic => 'تایید هویت پایه مالک؛ فعال‌سازی کارت‌به‌کارت و انتقال بانکی.',
            self::Business => 'تایید مدارک هویتی، بانکی و شغلی؛ فعال‌سازی درگاه پرداخت اینترنتی و اقساط.',
            self::Enterprise => 'تایید مدارک حقوقی و رسمی؛ فعال‌سازی قابلیت‌های پیشرفته و پرریسک.',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function submittable(): array
    {
        return [self::Basic, self::Business, self::Enterprise];
    }

    public static function fromInt(int $value): self
    {
        return self::tryFrom($value) ?? self::None;
    }
}
