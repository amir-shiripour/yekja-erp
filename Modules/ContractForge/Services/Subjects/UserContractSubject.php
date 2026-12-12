<?php

namespace Modules\ContractForge\Services\Subjects;

use App\Models\User;
use Modules\ContractForge\Contracts\ContractConditionSource;
use Modules\ContractForge\Contracts\ContractableEntity;

/**
 * Adapter that exposes an App\Models\User as a contractable entity without
 * touching the core User model (no trait, no interface, no behaviour change
 * anywhere else in the CRM).
 */
class UserContractSubject implements ContractableEntity, ContractConditionSource
{
    public function __construct(protected User $user)
    {
    }

    public function getContractEntityType(): string
    {
        return 'user';
    }

    public function getContractClientId(): ?int
    {
        // Users are not clinic clients; they are the contract party themselves.
        return null;
    }

    public function getContractTitle(): string
    {
        $name = trim((string) ($this->user->name ?? ''));

        return 'قرارداد کاربر' . ($name !== '' ? ' - ' . $name : '');
    }

    /**
     * Tokens available inside contract templates for the "user" entity.
     *
     * @return array<string, string>
     */
    public function getContractTokens(): array
    {
        $roles = $this->roleDisplayNames();

        return [
            'user_id'              => (string) $this->user->id,
            'user_name'            => (string) ($this->user->name ?? ''),
            'user_email'           => (string) ($this->user->email ?? ''),
            'user_mobile'          => (string) ($this->user->mobile ?? ''),
            'user_role_names'      => implode('، ', $roles),
            'user_role_keys'       => implode(', ', $this->roleKeys()),
            'user_account_age_days'   => (string) $this->accountAgeDays(),
            'user_account_age_years'  => (string) $this->accountAgeYears(),
            'user_created_at_jalali'  => $this->createdAtJalali(),
            'user_created_at'         => $this->createdAtGregorian(),
            'today_jalali'            => $this->todayJalali(),
        ];
    }

    /**
     * Whitelisted values used by rule conditions.
     *
     * @return array<string, mixed>
     */
    public function getConditionAttributes(): array
    {
        return [
            'user_name'          => (string) ($this->user->name ?? ''),
            'user_email'         => (string) ($this->user->email ?? ''),
            'user_mobile'        => (string) ($this->user->mobile ?? ''),
            'role_names'         => $this->roleKeys(),
            'account_age_days'   => $this->accountAgeDays(),
            'account_age_years'  => $this->accountAgeYears(),
            'email_verified'     => $this->user->email_verified_at !== null,
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'created_at'         => $this->createdAtGregorian(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function roleKeys(): array
    {
        if (! method_exists($this->user, 'getRoleNames')) {
            return [];
        }

        return $this->user->getRoleNames()->all();
    }

    /**
     * @return array<int, string>
     */
    protected function roleDisplayNames(): array
    {
        if (! method_exists($this->user, 'roles')) {
            return $this->roleKeys();
        }

        $names = $this->user->roles
            ->map(static fn ($role) => $role->display_name ?: $role->name)
            ->filter()
            ->values()
            ->all();

        return $names !== [] ? $names : $this->roleKeys();
    }

    protected function accountAgeDays(): int
    {
        $createdAt = $this->user->created_at;

        if (! $createdAt) {
            return 0;
        }

        return max(0, (int) floor($createdAt->diffInDays(now(), false)));
    }

    protected function accountAgeYears(): int
    {
        return (int) floor($this->accountAgeDays() / 365.25);
    }

    protected function hasTwoFactorEnabled(): bool
    {
        foreach (['two_factor_confirmed_at', 'two_factor_secret'] as $attribute) {
            if (! empty($this->user->{$attribute})) {
                return true;
            }
        }

        return false;
    }

    protected function createdAtGregorian(): string
    {
        return $this->user->created_at?->format('Y-m-d') ?? '';
    }

    protected function createdAtJalali(): string
    {
        return $this->toJalali($this->user->created_at);
    }

    protected function todayJalali(): string
    {
        return $this->toJalali(now());
    }

    protected function toJalali(?\DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            try {
                return \Morilog\Jalali\Jalalian::fromDateTime($date)->format('Y/m/d');
            } catch (\Throwable $e) {
                // fall through to gregorian format
            }
        }

        return $date->format('Y-m-d');
    }
}
