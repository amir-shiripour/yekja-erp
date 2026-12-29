<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Http\Middleware\ExpireRememberedSession;
use App\Listeners\StampRememberTokenIssuedAt;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

/**
 * Remember-me cookies are bounded to auth.remember_ttl_days of inactivity:
 * the Login listener stamps issuance, the middleware logs out stale
 * remember-authenticated requests. Ordinary sessions are untouched.
 */
class RememberTokenExpiryTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootIsolatedDatabase();
        $this->createUsersTable();
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_login_with_remember_stamps_issued_at(): void
    {
        $user = $this->makeUser();

        (new StampRememberTokenIssuedAt)->handle(new Login('web', $user, true));

        $this->assertNotNull($user->fresh()->remember_token_issued_at);
    }

    public function test_login_without_remember_does_not_stamp(): void
    {
        $user = $this->makeUser();

        (new StampRememberTokenIssuedAt)->handle(new Login('web', $user, false));

        $this->assertNull($user->fresh()->remember_token_issued_at);
    }

    public function test_fresh_remember_stamp_passes_through(): void
    {
        $user = $this->makeUser(['remember_token_issued_at' => now()]);

        Auth::shouldReceive('viaRemember')->andReturn(true);
        Auth::shouldReceive('logout')->never();

        $response = (new ExpireRememberedSession)->handle(
            $this->rememberRequest($user),
            fn () => response('ok')
        );

        $this->assertSame('ok', $response->getContent());
    }

    public function test_expired_remember_stamp_logs_out(): void
    {
        $user = $this->makeUser(['remember_token_issued_at' => now()->subDays(8)]);

        Auth::shouldReceive('viaRemember')->andReturn(true);
        Auth::shouldReceive('logout')->once();

        (new ExpireRememberedSession)->handle(
            $this->rememberRequest($user),
            fn () => response('ok')
        );
    }

    public function test_unstamped_legacy_token_gets_grace_window(): void
    {
        $user = $this->makeUser(['remember_token_issued_at' => null]);

        Auth::shouldReceive('viaRemember')->andReturn(true);
        Auth::shouldReceive('logout')->never();

        (new ExpireRememberedSession)->handle(
            $this->rememberRequest($user),
            fn () => response('ok')
        );

        $this->assertNotNull($user->fresh()->remember_token_issued_at);
    }

    public function test_active_remember_renews_the_window(): void
    {
        $user = $this->makeUser(['remember_token_issued_at' => now()->subDays(3)]);

        Auth::shouldReceive('viaRemember')->andReturn(true);
        Auth::shouldReceive('logout')->never();

        (new ExpireRememberedSession)->handle(
            $this->rememberRequest($user),
            fn () => response('ok')
        );

        $this->assertTrue(
            $user->fresh()->remember_token_issued_at->gt(now()->subMinute())
        );
    }

    public function test_session_login_is_not_bounded(): void
    {
        $user = $this->makeUser(['remember_token_issued_at' => now()->subDays(30)]);

        Auth::shouldReceive('viaRemember')->andReturn(false);
        Auth::shouldReceive('logout')->never();

        $response = (new ExpireRememberedSession)->handle(
            $this->rememberRequest($user),
            fn () => response('ok')
        );

        $this->assertSame('ok', $response->getContent());
    }

    private function makeUser(array $attributes = []): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'u' . uniqid() . '@example.test',
            'mobile' => '09' . random_int(100000000, 999999999),
            'password' => bcrypt('secret'),
        ]);

        if ($attributes !== []) {
            $user->forceFill($attributes)->save();
        }

        return $user->fresh();
    }

    private function rememberRequest(User $user): Request
    {
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);
        $request->setLaravelSession(app('session')->driver());

        return $request;
    }
}
