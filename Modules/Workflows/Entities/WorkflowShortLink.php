<?php

namespace Modules\Workflows\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WorkflowShortLink extends Model
{
    protected $table = 'workflow_short_links';

    protected $fillable = [
        'tenant_id',
        'code',
        'target_url',
        'target_hash',
        'clicks',
        'expires_at',
    ];

    protected $casts = [
        'clicks'     => 'integer',
        'expires_at' => 'datetime',
    ];

    /**
     * Resolve configured short link URL prefix (defaults to 'l').
     */
    public static function getPrefix(): string
    {
        try {
            $raw = (string) config('workflows.short_link_prefix', 'l');
            $clean = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $raw));
            if ($clean !== '') {
                return $clean;
            }
        } catch (\Throwable $e) {
        }

        return 'l';
    }

    /**
     * Create or reuse a short link for the given target URL.
     */
    public static function shorten(string $targetUrl, ?\DateTimeInterface $expiresAt = null): string
    {
        $targetUrl = trim($targetUrl);
        if ($targetUrl === '' || $targetUrl === '#') {
            return $targetUrl;
        }

        try {
            if (!Schema::hasTable('workflow_short_links')) {
                return $targetUrl;
            }

            $hash = hash('sha256', $targetUrl);

            $existing = self::query()
                ->where('target_hash', $hash)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->first();

            if ($existing) {
                return url('/' . self::getPrefix() . '/' . $existing->code);
            }

            $code = self::generateUniqueCode();

            $link = self::create([
                'code'        => $code,
                'target_url'  => $targetUrl,
                'target_hash' => $hash,
                'expires_at'  => $expiresAt,
            ]);

            return url('/' . self::getPrefix() . '/' . $link->code);
        } catch (\Throwable $e) {
            return $targetUrl;
        }
    }

    protected static function generateUniqueCode(int $length = 8): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code = Str::random($length);
            if (!self::query()->withoutGlobalScopes()->where('code', $code)->exists()) {
                return $code;
            }
        }

        return Str::random(10);
    }
}
