<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_guest_pages_share_the_same_language_and_direction(): void
    {
        foreach (['/', '/browse', '/login', '/register', '/ai-shop'] as $url) {
            $this->withUnencryptedCookie('smartcommerce-language', 'ar')->get($url)
                ->assertOk()
                ->assertSee('lang="ar" dir="rtl" data-language="ar"', false)
                ->assertSee('value="ar" selected', false);
        }
    }

    public function test_arabic_survives_logout_into_the_guest_storefront(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withUnencryptedCookie('smartcommerce-language', 'ar')
            ->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/')->assertOk()->assertSee('lang="ar" dir="rtl" data-language="ar"', false);
    }
}
