<?php

namespace Modules\ContractForge\Services\Subjects;

use Modules\ContractForge\Contracts\ContractConditionSource;
use Modules\ContractForge\Contracts\ContractableEntity;
use Modules\ResellerHub\App\Enums\AccountStatus;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Morilog\Jalali\Jalalian;
use Throwable;

/**
 * Adapter that exposes a reseller subaccount (ResellerHub) as a contractable
 * entity.
 *
 * Deliberately read-only: it never writes to the subaccount, never touches the
 * linked user, and only surfaces a small whitelisted set of attributes. Fields
 * such as `password`, `settings` and `limits` are never exposed, so a template
 * or a rule condition can never leak them into a rendered contract.
 */
class SubAccountContractSubject implements ContractableEntity, ContractConditionSource
{
    public function __construct(protected ResellerSubAccount $subAccount)
    {
    }

    public function getContractEntityType(): string
    {
        return 'sub_account';
    }

    public function getContractClientId(): ?int
    {
        // Sub-accounts are not clinic clients; they are the contract party.
        return null;
    }

    public function getContractTitle(): string
    {
        $name = trim((string)($this->subAccount->name ?? ''));
        $company = trim((string)($this->subAccount->company_name ?? ''));

        if ($company !== '' && $company !== $name) {
            return 'قرارداد زیرمجموعه' . ($name !== '' ? ' - ' . $name : '') . ' (' . $company . ')';
        }

        return 'قرارداد زیرمجموعه' . ($name !== '' ? ' - ' . $name : '');
    }

    /**
     * Tokens available inside contract templates for the "sub_account" entity.
     *
     * @return array<string, string>
     */
    public function getContractTokens(): array
    {
        return [
            'sub_account_id' => (string)($this->subAccount->id ?? ''),
            'sub_account_name' => (string)($this->subAccount->name ?? ''),
            'sub_account_email' => (string)($this->subAccount->email ?? ''),
            'sub_account_mobile' => (string)($this->subAccount->mobile ?? ''),
            'sub_account_company' => (string)($this->subAccount->company_name ?? ''),
            'sub_account_status' => (string)($this->subAccount->status ?? ''),
            'sub_account_status_label' => $this->statusLabel(),
            'sub_account_created_at' => $this->createdAtGregorian(),
            'sub_account_created_at_jalali' => $this->createdAtJalali(),
            'reseller_name' => $this->resellerName(),
            'tenant_name' => $this->tenantName(),
            'today_jalali' => $this->todayJalali(),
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
            'sub_account_name' => (string)($this->subAccount->name ?? ''),
            'sub_account_email' => (string)($this->subAccount->email ?? ''),
            'sub_account_mobile' => (string)($this->subAccount->mobile ?? ''),
            'sub_account_company' => (string)($this->subAccount->company_name ?? ''),
            'sub_account_status' => (string)($this->subAccount->status ?? ''),
            'created_at' => $this->createdAtGregorian(),
        ];
    }

    protected function statusLabel(): string
    {
        $status = (string)($this->subAccount->status ?? '');

        if ($status === '') {
            return '';
        }

        if (class_exists(AccountStatus::class)) {
            $enum = AccountStatus::fromOrDefault($status);

            if ($enum) {
                return $enum->label();
            }
        }

        return $status;
    }

    /**
     * Reseller company name. Guarded so a missing/lazy-failing relation can
     * never break contract rendering.
     */
    protected function resellerName(): string
    {
        try {
            $reseller = $this->subAccount->relationLoaded('reseller')
                ? $this->subAccount->reseller
                : $this->subAccount->reseller()->first();
        } catch (Throwable $e) {
            return '';
        }

        return (string)($reseller->company_name ?? $reseller->name ?? '');
    }

    protected function tenantName(): string
    {
        try {
            $tenant = $this->subAccount->relationLoaded('tenant')
                ? $this->subAccount->tenant
                : $this->subAccount->tenant()->first();
        } catch (Throwable $e) {
            return '';
        }

        return (string)($tenant->name ?? '');
    }

    protected function createdAtGregorian(): string
    {
        return $this->subAccount->created_at?->format('Y-m-d') ?? '';
    }

    protected function createdAtJalali(): string
    {
        return $this->toJalali($this->subAccount->created_at);
    }

    protected function todayJalali(): string
    {
        return $this->toJalali(now());
    }

    protected function toJalali(?\DateTimeInterface $date): string
    {
        if (!$date) {
            return '';
        }

        if (class_exists(Jalalian::class)) {
            try {
                return Jalalian::fromDateTime($date)->format('Y/m/d');
            } catch (Throwable $e) {
                // fall through to Gregorian format
            }
        }

        return $date->format('Y-m-d');
    }
}
