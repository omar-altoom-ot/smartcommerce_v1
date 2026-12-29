<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    private function admin(array $attributes = []): User
    {
        $admin = User::factory()->create($attributes);
        $admin->role = 'admin';
        $admin->save();

        return $admin;
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Role test rice', 'slug' => 'role-test-rice-'.uniqid(),
            'price' => '2.50', 'stock' => 10,
        ], $attributes));
    }

    public function test_admin_api_requires_an_administrator_session(): void
    {
        $this->getJson('/api/admin/products')->assertUnauthorized();
        $this->actingAs($this->customer(), 'web')->getJson('/api/admin/products')->assertForbidden();
    }

    public function test_admin_navigation_returns_styled_pages_on_the_first_request(): void
    {
        $this->actingAs($this->admin(), 'web');
        foreach (['/admin', '/admin/products', '/admin/orders', '/admin/settings'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('smartcommerce-theme')
                ->assertSee('css/theme.css')
                ->assertSee('admin-sidebar')
                ->assertDontSee('Loading dashboard');
        }
    }

    public function test_admin_session_can_read_json_and_submit_a_blade_form_to_the_api(): void
    {
        $this->actingAs($this->admin(), 'web');
        $this->getJson('/api/admin')->assertOk()->assertJsonPath('orderCount', 0);
        $this->get('/admin/categories')->assertOk()->assertSee(route('api.admin.categories.store'));
        $this->from('/admin/categories')->post('/api/admin/categories', ['name' => 'Bakery'])
            ->assertOk()->assertJsonPath('message', 'Category added.');
        $this->getJson('/api/admin/categories')->assertOk()->assertJsonPath('categories.0.name', 'Bakery');
        $this->postJson('/api/admin/categories', ['name' => 'Bakery'])->assertUnprocessable();
        $this->postJson('/api/admin/logout')->assertOk()->assertJsonPath('message', 'Signed out.');
        $this->assertGuest('web');
    }

    public function test_guests_are_sent_to_the_admin_login_from_admin_routes(): void
    {
        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/customers', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_guests_are_sent_to_the_storefront_login_from_customer_routes(): void
    {
        foreach (['/dashboard', '/orders', '/wishlist', '/profile', '/cart', '/checkout'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_customers_cannot_reach_any_admin_route(): void
    {
        $customer = $this->customer();
        $order = Order::create([
            'user_id' => $customer->id, 'order_number' => 'ROLE-1', 'status' => 'new',
            'payment_method' => 'cod', 'payment_status' => 'pending', 'contact_email' => $customer->email,
            'phone' => '123', 'first_name' => 'Test', 'last_name' => 'User', 'address' => 'Street',
            'city' => 'Amman', 'subtotal' => 1, 'total' => 1,
        ]);
        $category = Category::create(['name' => 'Role category', 'slug' => 'role-category']);
        $product = $this->product();

        $this->actingAs($customer);

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/categories', '/admin/customers', '/admin/reviews', '/admin/messages', '/admin/settings', '/admin/notifications', '/admin/profile'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->get('/admin/orders/'.$order->id)->assertForbidden();
        $this->patchJson('/api/admin/orders/'.$order->id, ['status' => 'preparing'])->assertForbidden();
        $this->postJson('/api/admin/products', ['name' => 'Hijack', 'price' => '1', 'stock' => 1])->assertForbidden();
        $this->patchJson('/api/admin/products/'.$product->id, ['price' => '1', 'stock' => 1, 'is_active' => '1'])->assertForbidden();
        $this->deleteJson('/api/admin/products/'.$product->id)->assertForbidden();
        $this->postJson('/api/admin/categories', ['name' => 'Hijack'])->assertForbidden();
        $this->patchJson('/api/admin/categories/'.$category->id, ['name' => 'Hijack'])->assertForbidden();
        $this->deleteJson('/api/admin/categories/'.$category->id)->assertForbidden();
        $this->patchJson('/api/admin/settings', ['name' => 'Hijack'])->assertForbidden();
        $this->postJson('/api/admin/logout')->assertForbidden();
    }

    public function test_admins_can_access_admin_routes_and_customer_storefront_routes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/products/create', '/admin/categories', '/admin/customers', '/admin/reviews', '/admin/messages', '/admin/settings', '/admin/notifications', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['/', '/browse', '/recommendations', '/profile', '/dashboard', '/orders', '/wishlist', '/history', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/categories')->assertRedirect('/#categories');
        $this->get('/contact')->assertRedirect(route('admin.support-chat'));
    }

    public function test_admin_cannot_use_customer_cart(): void
    {
        $this->actingAs($this->admin())->get('/cart')->assertForbidden();
    }

    public function test_admin_and_customer_cannot_share_each_others_records(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);
        $cartItem = $customer->cart->items()->firstOrFail();
        $this->actingAs($admin)->patch('/cart/items/'.$cartItem->id, ['quantity' => 2])->assertForbidden();
        $this->actingAs($admin)->delete('/cart/remove/'.$cartItem->id)->assertForbidden();

        $this->actingAs($customer)->post('/wishlist', ['product_id' => $product->id]);
        $wishlist = $customer->wishlistItems()->firstOrFail();
        $this->actingAs($admin)->delete('/wishlist/'.$wishlist->id)->assertNotFound();

        $this->actingAs($customer)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);
        $this->post('/checkout', [
            'email' => $customer->email, 'phone' => '0790000000', 'first_name' => 'Test',
            'last_name' => 'User', 'address' => 'Street 1', 'city' => 'Amman', 'payment_method' => 'cod',
        ])->assertRedirect('/confirmation');
        $order = $customer->orders()->firstOrFail();

        $this->actingAs($admin)->get('/orders/'.$order->id)->assertNotFound();
        $this->actingAs($admin)->patch('/orders/'.$order->id.'/cancel')->assertNotFound();
    }

    public function test_storefront_login_and_logout_work_for_customers(): void
    {
        $customer = $this->customer(['email' => 'role.customer@example.test', 'password' => Hash::make('secret-pass-123')]);

        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $customer->email, 'password' => 'secret-pass-123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_login_rejects_customer_accounts_and_accepts_admins(): void
    {
        $customer = $this->customer(['email' => 'role.customer2@example.test', 'password' => Hash::make('secret-pass-123')]);
        $admin = $this->admin(['email' => 'role.admin@example.test', 'password' => Hash::make('secret-pass-123')]);

        $this->postJson('/api/admin/login', ['email' => $customer->email, 'password' => 'secret-pass-123'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();

        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'secret-pass-123'])
            ->assertOk();
        $this->assertAuthenticatedAs($admin);
    }
}
