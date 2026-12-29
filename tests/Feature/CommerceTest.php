<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SmartList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = [])
    {
        return Product::create(array_merge([
            'name' => 'Rice 1kg', 'slug' => 'rice-'.uniqid(), 'price' => '1.25', 'stock' => 10,
        ], $attributes));
    }

    private function customer()
    {
        return User::factory()->create();
    }

    private function admin()
    {
        $admin = $this->customer();
        $admin->role = 'admin';
        $admin->save();

        return $admin;
    }

    private function checkoutData()
    {
        return [
            'email' => 'customer@example.com', 'phone' => '0790000000',
            'first_name' => 'Test', 'last_name' => 'Customer', 'address' => 'Street 1',
            'city' => 'Amman', 'payment_method' => 'cod',
        ];
    }

    public function test_customer_cannot_access_admin_or_register_as_admin(): void
    {
        $this->post('/register', [
            'name' => 'Customer', 'email' => 'new@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'customer']);
        $this->get('/admin')->assertForbidden();
        $this->patch('/profile', ['name' => 'Updated', 'email' => 'new@example.com', 'role' => 'admin'])->assertRedirect();
        $this->assertDatabaseHas('users', ['name' => 'Updated', 'role' => 'customer']);
    }

    public function test_admin_login_rejects_customer_credentials(): void
    {
        User::factory()->create(['email' => 'customer@example.com']);
        $this->postJson('/api/admin/login', ['email' => 'customer@example.com', 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_catalog_filters_and_hides_inactive_products(): void
    {
        $category = Category::create(['name' => 'Dairy', 'slug' => 'dairy']);
        $this->product(['name' => 'Visible milk', 'category_id' => $category->id]);
        $hidden = $this->product(['name' => 'Hidden milk', 'is_active' => false]);
        $this->get('/browse?search=milk&category='.$category->id)->assertOk()->assertSee('Visible milk')->assertDontSee('Hidden milk');
        $this->get('/product/'.$hidden->id)->assertNotFound();
    }

    public function test_cart_merges_items_and_rejects_overstock_and_other_users_items(): void
    {
        $product = $this->product(['stock' => 3]);
        $user = $this->customer();
        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
        $item = $user->cart->items()->first();
        $this->assertSame(3, $item->quantity);
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('cart');
        $this->actingAs($this->customer())->delete('/cart/remove/'.$item->id)->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);
    }

    public function test_checkout_uses_current_prices_and_preserves_snapshots(): void
    {
        $product = $this->product();
        $user = $this->customer();
        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);
        $product->update(['price' => '2.10']);
        $this->post('/checkout', [...$this->checkoutData(), 'total' => 0, 'payment_status' => 'paid'])->assertRedirect('/confirmation');
        $order = $user->orders()->firstOrFail();
        $this->assertSame('4.20', $order->total);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $product->update(['name' => 'Changed', 'price' => 99]);
        $product->delete();
        $item = $order->items()->first();
        $this->assertSame('Rice 1kg', $item->product_name);
        $this->assertSame('2.10', $item->unit_price);
        $this->assertNull($item->product_id);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Rice 1kg')->assertSee('4.20');
        $this->getJson('/orders/'.$order->id)->assertOk()->assertJson(['status' => 'new', 'payment_status' => 'pending']);
        $this->get('/confirmation')->assertOk()->assertSee($order->order_number);
        $this->actingAs($this->customer())->get('/orders/'.$order->id)->assertNotFound();
    }

    public function test_checkout_rolls_back_when_stock_changes_and_rejects_card(): void
    {
        $product = $this->product();
        $user = $this->customer();
        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/checkout', [...$this->checkoutData(), 'payment_method' => 'card'])->assertSessionHasErrors('payment_method');
        $product->update(['stock' => 1]);
        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_order_cancellation_restores_stock_only_once(): void
    {
        $product = $this->product();
        $this->actingAs($this->customer())->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/checkout', $this->checkoutData());
        $order = Order::first();
        $this->actingAs($this->admin())->patchJson('/api/admin/orders/'.$order->id, ['status' => 'cancelled'])->assertOk();
        $this->get('/admin/orders')->assertOk()->assertSee($order->order_number);
        $this->assertSame(10, $product->fresh()->stock);
        $this->patchJson('/api/admin/orders/'.$order->id, ['status' => 'cancelled'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_wishlist_is_unique_and_owned_by_user(): void
    {
        $product = $this->product();
        $user = $this->customer();
        $this->actingAs($user)->post('/wishlist', ['product_id' => $product->id]);
        $this->post('/wishlist', ['product_id' => $product->id]);
        $this->assertDatabaseCount('wishlist_items', 1);
        $this->get('/wishlist')->assertOk()->assertSee($product->name);
        $id = $user->wishlistItems()->first()->id;
        $this->actingAs($this->customer())->delete('/wishlist/'.$id)->assertNotFound();
    }

    public function test_ai_cannot_introduce_unknown_products_and_guest_lists_are_private(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        $product = $this->product();
        $alternative = $this->product(['name' => 'Basmati 500g']);
        Http::preventStrayRequests();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode([
                'question' => '', 'items' => [
                    ['product_id' => $product->id, 'name' => 'Rice', 'detail' => 'For dinner', 'quantity' => 2],
                    ['product_id' => $alternative->id, 'name' => 'Rice', 'detail' => '', 'quantity' => 4],
                    ['product_id' => 9999, 'name' => 'Invented', 'detail' => '', 'quantity' => 1],
                ],
            ])]]],
        ])]);
        $owner = User::factory()->create(['role' => 'customer']);
        $this->actingAs($owner)->post('/smart-list', ['prompt' => 'Rice for dinner', 'servings' => 4])->assertRedirect();
        Http::assertSent(fn ($request) => $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['provider']['require_parameters'] === true
            && $request['stream'] === false
            && $request['model'] === 'openrouter/free'
            && $request['response_format']['type'] === 'json_schema'
            && $request['response_format']['json_schema']['strict'] === true);
        $list = SmartList::firstOrFail();
        $first = $list->items()->where('product_id', $product->id)->firstOrFail();
        $second = $list->items()->where('product_id', $alternative->id)->firstOrFail();
        $this->get('/results/'.$list->id)->assertOk()->assertSee('Rice 1kg')->assertDontSee('Invented')
            ->assertSee('name="items['.$first->id.'][quantity]"', false)
            ->assertSee('name="items['.$second->id.'][quantity]"', false);
        $this->assertFalse($list->items()->where('name', 'Invented')->exists());
        $this->actingAs($this->customer())->get('/results/'.$list->id)->assertNotFound();
        $this->actingAs($owner)->withSession(['smart_list_id' => $list->id])
            ->post('/smart-lists/'.$list->id.'/choose', ['items' => [$first->id => ['quantity' => 2], $second->id => ['id' => $second->id, 'quantity' => 4]]])
            ->assertRedirect('/cart');
        $this->assertDatabaseHas('cart_items', ['product_id' => $alternative->id, 'quantity' => 4]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
        $this->get('/history')->assertOk()->assertSee('Rice for dinner');
        $this->assertNotNull($list->fresh()->user_id);
    }

    public function test_smart_list_reports_unavailable_items_above_matches_without_substituting_fries_for_chips(): void
    {
        $this->withUnencryptedCookie('smartcommerce-language', 'ar');
        config(['services.openrouter.key' => 'test-key']);
        $fries = $this->product(['name' => 'بطاطا مجمدة']);
        $rice = $this->product(['name' => 'رز مصري']);
        Http::preventStrayRequests();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'question' => '',
                'items' => [
                    ['product_id' => $fries->id, 'name' => 'بطاطا مجمدة', 'detail' => '', 'quantity' => 1],
                    ['product_id' => 0, 'name' => 'شوكولاته', 'detail' => '', 'quantity' => 1],
                    ['product_id' => $rice->id, 'name' => 'رز مصري', 'detail' => '', 'quantity' => 1],
                ],
            ])]]],
        ])]);

        $response = $this->actingAs($this->customer())->post('/smart-list', [
            'prompt' => 'بدي شيبس وشوكولاته ورز مصري',
        ])->assertRedirect()->assertSessionDoesntHaveErrors();

        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSeeInOrder(['أصناف غير متوفرة حاليًا', 'شيبس، شوكولاته', 'Matched'])
            ->assertDontSee('بطاطا مجمدة');
    }

    public function test_only_the_demo_shopper_bypasses_the_smart_list_daily_limit(): void
    {
        config(['services.openrouter.key' => '']);
        $this->product();
        $demo = User::factory()->create(['email' => 'demo.shopper.1@example.test']);
        $other = $this->customer();
        $day = now('Asia/Amman')->toDateString();
        $demoKey = 'smart-list:'.$demo->id.':'.$day;
        Cache::put($demoKey, 3);
        Cache::put('smart-list:'.$other->id.':'.$day, 3);

        $this->actingAs($demo)->post('/smart-list', ['prompt' => 'Rice'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame(3, Cache::get($demoKey));
        $this->assertDatabaseCount('smart_lists', 1);

        $this->actingAs($other)->post('/smart-list', ['prompt' => 'Rice'])
            ->assertSessionHasErrors(['prompt' => 'You have used your 3 daily requests. Try again tomorrow (Amman time).']);
        $this->assertDatabaseCount('smart_lists', 1);
    }

    public function test_ai_failure_does_not_create_a_list(): void
    {
        config(['services.openrouter.key' => 'test-key', 'services.openrouter.model' => 'test-model']);
        $this->product();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([], 503)]);
        $this->actingAs($this->customer())->post('/smart-list', ['prompt' => 'Rice'])->assertSessionHasErrors('prompt');
        $this->assertDatabaseCount('smart_lists', 0);
    }

    public function test_household_products_are_matched_without_asking_for_servings(): void
    {
        $this->withUnencryptedCookie('smartcommerce-language', 'ar');
        config(['services.openrouter.key' => 'test-key']);
        $this->product(['name' => 'أكواب بلاستيكية']);
        Http::preventStrayRequests();
        Http::fake();

        $spoons = $this->actingAs($this->customer())->post('/smart-list', ['prompt' => 'ملاعق']);
        $spoons->assertRedirect()->assertSessionMissing('question');
        $this->get($spoons->headers->get('Location'))->assertSee('أصناف غير متوفرة حاليًا')->assertSee('ملاعق');

        $cups = $this->post('/smart-list', ['prompt' => 'كاسات بلاستك', 'servings' => 1]);
        $cups->assertRedirect()->assertSessionMissing('question');
        $this->get($cups->headers->get('Location'))->assertSee('أكواب بلاستيكية')->assertDontSee('أصناف غير متوفرة حاليًا');
        Http::assertNothingSent();
    }

    public function test_recipe_question_is_shown_before_creating_results(): void
    {
        config(['services.openrouter.key' => 'test-key', 'services.openrouter.model' => 'test-model']);
        $this->product();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode([
                'question' => 'How many people?', 'items' => [],
            ])]]],
        ])]);
        $this->actingAs($this->customer())->post('/smart-list', ['prompt' => 'Kabsa'])->assertRedirect('/ai-shop')->assertSessionHas('question', 'How many people?');
        $this->get('/ai-shop')->assertOk()->assertSee('How many people?')->assertSee('data-prompt="Kabsa"', false);
        $this->assertDatabaseCount('smart_lists', 0);
    }

    public function test_mansaf_lists_all_ingredients_and_marks_missing_ones(): void
    {
        $this->withUnencryptedCookie('smartcommerce-language', 'ar');
        $this->product(['name' => 'جميد كركي 500 غرام']);
        $this->product(['name' => 'لحم غنم 1 كيلو']);
        Http::preventStrayRequests();
        Http::fake();
        config(['services.openrouter.key' => 'test-key']);
        $this->actingAs($this->customer())->post('/smart-list', ['prompt' => 'منسف'])
            ->assertRedirect('/ai-shop')->assertSessionHas('question', 'كم عدد الأشخاص؟');

        $response = $this->post('/smart-list', ['prompt' => 'منسف لـ ٨'])
            ->assertRedirect()->assertSessionDoesntHaveErrors()->assertSessionMissing('question');
        $list = SmartList::firstOrFail();
        $this->assertSame(6, $list->items()->count());
        $this->assertSame(2, (int) $list->items()->where('name', 'لحم غنم')->value('quantity'));
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSeeInOrder(['أصناف غير متوفرة حاليًا', 'رز، خبز شراك، سمنة، لوز', 'جميد كركي 500 غرام']);
        Http::assertNothingSent();
    }

    public function test_maqluba_requests_servings_and_lists_unavailable_ingredients(): void
    {
        $this->withUnencryptedCookie('smartcommerce-language', 'ar');
        $chicken = $this->product(['name' => 'أفخاذ دجاج 1 كيلو']);
        $rice = $this->product(['name' => 'رز مصري']);
        $responseWith = fn ($question, $items, $ingredients = []) => ['choices' => [[
            'finish_reason' => 'stop',
            'message' => ['content' => json_encode(compact('question', 'ingredients', 'items'))],
        ]]];
        Http::preventStrayRequests();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
            ->push($responseWith('كم عدد الأشخاص؟', []))
            ->push(['choices' => [['finish_reason' => 'length', 'message' => ['content' => '{']]]])
            ->push($responseWith('', [
                ['product_id' => $chicken->id, 'name' => 'دجاج', 'detail' => '', 'quantity' => 1],
                ['product_id' => $rice->id, 'name' => 'رز', 'detail' => '', 'quantity' => 1],
            ], ['دجاج', 'رز', 'باذنجان']))]);
        config(['services.openrouter.key' => 'test-key']);

        $this->actingAs($this->customer())->post('/smart-list', ['prompt' => 'مقلوبه'])
            ->assertRedirect('/ai-shop')->assertSessionHas('question', 'كم عدد الأشخاص؟');

        $response = $this->post('/smart-list', ['prompt' => 'مقلوبه', 'servings' => 4])
            ->assertRedirect()->assertSessionDoesntHaveErrors()->assertSessionMissing('question');
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSeeInOrder(['أصناف غير متوفرة حاليًا', 'باذنجان', 'أفخاذ دجاج 1 كيلو'])
            ->assertSee('رز مصري');
        Http::assertSentCount(3);
    }

    public function test_password_reset_requires_valid_token_and_changes_password(): void
    {
        $user = $this->customer();
        $token = Password::createToken($user);
        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))->assertOk();
        $data = ['email' => $user->email, 'token' => 'invalid', 'password' => 'new-password123', 'password_confirmation' => 'new-password123'];
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->post('/reset-password', [...$data, 'token' => $token])->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    public function test_admin_views_render_with_real_records(): void
    {
        $this->product();
        $this->actingAs($this->admin());
        foreach (['/admin', '/admin/products', '/admin/categories', '/admin/orders', '/admin/customers', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
