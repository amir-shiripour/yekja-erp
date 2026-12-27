<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite\Landing;

use App\Models\Tenant;
use App\Tenancy\PublicSite\PublicSiteContext;

/**
 * A module's contribution to the public tenant landing page.
 *
 * The landing page is module-agnostic: each module may register a provider
 * (tagged as "landing.providers" in the container). Providers are resolved
 * only when their module is active for the current tenant, then merged by
 * priority — highest priority becomes the page's primary module (hero CTA,
 * headline defaults, sticky CTA, SEO), lower ones contribute extra sections
 * or fallback presence content.
 *
 * Normalized contribution shape (all keys optional):
 *  - tagline: string                      header subtitle ('' hides it)
 *  - hero: array{title?, subtitle?, cta?, visual?}
 *      cta: array{label, url, icon}
 *      visual: array{type: string, title: string, items: array<int, mixed>}
 *  - stats: array<int, array{value: string, label: string}>
 *  - sections: array<string, array{
 *        type: string, id: string, title: string, subtitle?: string,
 *        enabled?: bool, fallback_only?: bool, data?: array
 *    }>
 *  - features: array<int, array{icon?: string, title: string, text: string, url?: ?string, fallback_only?: bool}>
 *  - faq: array<int, array{q: string, a: string, fallback_only?: bool}>
 *  - nav: array<int, array{href: string, label: string, icon?: string, fallback_only?: bool}>
 *  - work_hours: ?string
 *  - about_text: ?string
 *  - cta: ?array{label: string, url: string, icon?: string, header_label?: string}
 *  - cta_title: ?string
 *  - sticky_label: ?string
 *  - seo: array{title?: ?string, description?: ?string}
 */
interface LandingProvider
{
    /** Stable provider key, e.g. "booking", "market", "presence". */
    public function key(): string;

    /** Higher value wins when choosing the primary module for the hero/CTA. */
    public function priority(): int;

    /** Whether this provider applies to the given tenant (module gate). */
    public function isAvailable(Tenant $tenant, PublicSiteContext $context, array $shared): bool;

    /**
     * Build this provider's normalized landing contribution.
     *
     * @param  array  $shared  brand, config (admin landing settings), fa (digits formatter), modules, modules_hash
     * @return array<string, mixed>
     */
    public function compose(Tenant $tenant, PublicSiteContext $context, array $shared): array;
}
