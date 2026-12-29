<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;

/**
 * Stamps when a remember-me credential is issued by a real sign-in.
 * Re-entries through the remember cookie itself are skipped: the guard's
 * viaRemember flag is already set when this event fires, and renewing the
 * stamp there would reset the clock before ExpireRememberedSession ever
 * gets to evaluate staleness. That middleware owns the sliding refresh.
 */
class StampRememberTokenIssuedAt
{
    public function handle(Login $event): void
    {
        if (!$event->remember || Auth::guard($event->guard)->viaRemember()) {
            return;
        }

        $event->user->forceFill([
            'remember_token_issued_at' => now(),
        ])->save();
    }
}
