<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Obsolete impersonation recovery cookie. It is never issued any more;
        // it must reach GuardImpersonationSession intact so it can be purged
        // from the browser (on path-based tenancy it leaked into the central panel).
        'impersonator_token',
    ];
}
