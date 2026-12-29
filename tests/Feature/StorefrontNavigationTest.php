<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_contact_remains_available_and_customer_contact_is_blocked(): void
    {
        $this->get('/contact')->assertOk()->assertSee('mailto:');

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get('/contact')->assertRedirect(route('support-chat'));
        $this->post('/contact', [
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'message' => 'This should not be accepted.',
        ])->assertForbidden();
        $this->assertDatabaseCount('contact_messages', 0);

        $this->get('/')->assertDontSee('mailto:')->assertDontSee('href="'.route('contact').'"', false);
    }

    public function test_categories_redirect_to_home_anchor_and_navbar_search_is_absent(): void
    {
        $this->get('/categories')->assertRedirect('/#categories');
        $this->get('/')->assertOk()
            ->assertSee('id="smartcommerce-react"', false)
            ->assertSee('href="'.route('home').'#categories"', false)
            ->assertDontSee('class="header-search"', false)
            ->assertDontSee('class="mobile-search"', false);
    }

    public function test_guest_can_still_submit_contact_message(): void
    {
        $this->post('/contact', [
            'name' => 'Guest',
            'email' => 'guest@example.test',
            'message' => 'Please contact me about my order.',
        ])->assertRedirect();

        $this->assertSame('guest@example.test', ContactMessage::query()->firstOrFail()->email);
    }
}
