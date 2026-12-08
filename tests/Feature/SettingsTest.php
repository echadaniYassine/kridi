<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_change_shop_name_and_language(): void
    {
        $user = User::factory()->create(['shop_name' => 'Ancien Nom', 'locale' => 'fr']);

        $this->actingAs($user)
            ->put(route('settings.profile'), [
                'name' => $user->name,
                'shop_name' => 'Hanout Jdid',
                'email' => $user->email,
                'locale' => 'ar',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Hanout Jdid', $user->shop_name);
        $this->assertSame('ar', $user->locale);
    }

    public function test_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.profile'), [
                'name' => $user->name,
                'shop_name' => $user->shop_name,
                'email' => 'taken@example.test',
                'locale' => 'fr',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create(); // factory password is "password"

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'wrong',
                'password' => 'Nouveau-Pass-2026',
                'password_confirmation' => 'Nouveau-Pass-2026',
            ])
            ->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'password',
                'password' => 'Nouveau-Pass-2026',
                'password_confirmation' => 'Nouveau-Pass-2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Nouveau-Pass-2026', $user->fresh()->password));
    }
}
