<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_is_the_default_and_left_to_right(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Connexion');
    }

    public function test_guest_can_switch_to_arabic_and_the_page_turns_right_to_left(): void
    {
        $this->post(route('locale'), ['locale' => 'ar'])->assertRedirect();

        $this->get(route('login'))
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تسجيل الدخول');
    }

    public function test_owner_language_is_saved_on_their_account(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->actingAs($user)->post(route('locale'), ['locale' => 'ar']);

        $this->assertSame('ar', $user->fresh()->locale);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertSee('dir="rtl"', false);
    }

    public function test_unknown_languages_are_refused(): void
    {
        $this->post(route('locale'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }
}
