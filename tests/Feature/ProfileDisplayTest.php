<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_displays_information_until_editing_is_requested(): void
    {
        $user = User::factory()->create(['phone' => '0791234567', 'location' => 'Amman']);
        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee($user->name)->assertSee($user->email)->assertSee('0791234567')
            ->assertSee('Edit profile')->assertSee('Change password')
            ->assertDontSee('id="profile-name"', false)
            ->assertDontSee('id="current_password"', false)
            ->assertDontSee('class="account-nav"', false);
        $this->get('/profile?edit=details')->assertOk()
            ->assertSee('id="profile-name"', false)->assertSee('Save details')
            ->assertDontSee('id="current_password"', false);
        $this->get('/profile?edit=password')->assertOk()
            ->assertSee('id="current_password"', false)
            ->assertDontSee('id="profile-name"', false);
    }

    public function test_saved_details_return_to_display_mode_and_errors_keep_the_form_visible(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Shopper', 'email' => $user->email, 'phone' => '', 'location' => 'Amman',
        ])->assertRedirect(route('profile'));
        $this->get('/profile')->assertSee('Updated Shopper')->assertDontSee('id="profile-name"', false);
        $this->from('/profile?edit=details')->patch('/profile', ['name' => '', 'email' => 'invalid'])
            ->assertRedirect('/profile?edit=details')->assertSessionHasErrors(['name', 'email']);
        $this->get('/profile?edit=details')->assertSee('id="profile-name"', false);
    }
}
