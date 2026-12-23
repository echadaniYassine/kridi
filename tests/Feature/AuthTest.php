<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Yassine',
            'shop_name' => 'Hanout Test',
            'business_type' => 'grocery',
            'email' => 'owner@example.test',
            'password' => 'Kridi-Test-2026',
            'password_confirmation' => 'Kridi-Test-2026',
        ], $overrides);
    }

    public function test_register_creates_a_shop_owner_in_the_chosen_language(): void
    {
        $this->post(route('locale'), ['locale' => 'ar']);

        $this->post(route('register'), $this->registration())->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'role' => 'owner',
            'locale' => 'ar',
        ]);
        $this->assertDatabaseHas('shops', ['name' => 'Hanout Test']);
    }

    public function test_shop_name_is_required(): void
    {
        $this->post(route('register'), $this->registration(['shop_name' => '']))
            ->assertSessionHasErrors('shop_name');

        $this->assertGuest();
    }

    public function test_login_works_and_wrong_password_fails(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);

        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_blocked_after_five_failed_attempts(): void
    {
        User::factory()->create(['email' => 'owner@example.test']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'wrong-'.$attempt]);
        }

        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertStatus(429);
        $this->assertGuest();
    }
}
