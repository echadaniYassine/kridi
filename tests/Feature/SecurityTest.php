<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_the_security_headers_and_a_csp_with_a_nonce(): void
    {
        $response = $this->get(route('login'));

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $m);
        $response->assertSee('nonce="'.$m[1].'"', false); // the theme script runs, injected ones don't
        $response->assertDontSee('onclick=', false);
    }

    public function test_typed_html_is_shown_as_text_never_run(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('customers.store'), [
            'first_name' => '<script>alert(1)</script>', 'last_name' => 'X', 'phone' => '0612345678',
        ]);

        $this->get(route('customers.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_sign_up_and_reset_links_are_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/forgot-password', ['email' => "a{$i}@example.test"]);
        }
        $this->post('/forgot-password', ['email' => 'a6@example.test'])->assertStatus(429);

        foreach (range(1, 5) as $i) {
            $this->post('/register', []);
        }
        $this->post('/register', [])->assertStatus(429);
    }

    public function test_unused_fortify_routes_are_gone(): void
    {
        $this->assertFalse(Route::has('user-profile-information.update'));
        $this->assertFalse(Route::has('user-password.update'));
        $this->assertFalse(Route::has('passkey.login'));
    }

    public function test_two_step_login_is_gone(): void
    {
        $this->assertFalse(Route::has('two-factor.enable'));
        $this->assertFalse(Route::has('two-factor.login'));
    }

    public function test_debug_is_forced_off_in_production(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        $this->assertFalse(config('app.debug'));
    }
}
