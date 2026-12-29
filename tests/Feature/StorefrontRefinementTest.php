<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SmartList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontRefinementTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_service_has_a_public_page_and_guest_login_returns_to_it(): void
    {
        $this->get('/ai-shop?prompt=Mansaf')->assertOk()->assertSee('smartcommerce-react');
        $this->get('/login?from=assistant')->assertOk()->assertSessionHas('url.intended', route('ai.page'));
    }

    public function test_catalog_is_localized_across_api_and_blade_without_rewriting_source(): void
    {
        $category = Category::create(['name' => 'Fresh', 'slug' => 'fresh']);
        $product = Product::create(['name' => 'تفاح أحمر', 'detail' => 'تفاح طازج ومقرمش · عبوة 1 كيلو', 'slug' => 'red-apples', 'category_id' => $category->id, 'price' => '1.50', 'stock' => 10, 'is_active' => true]);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.name', 'Red apples');
        $this->get('/browse')->assertOk()->assertSee('Red apples')->assertDontSee('تفاح أحمر');
        $this->withUnencryptedCookie('smartcommerce-language', 'ar')->get('/product/'.$product->id)
            ->assertOk()->assertSee('تفاح أحمر')->assertSee('الخضار والفواكه');
        $this->assertSame('تفاح أحمر', $product->fresh()->name);
        $product->translations()->create(['locale' => 'en', 'name' => 'Orchard red apples', 'detail' => 'Reviewed translation']);
        $this->assertSame('Orchard red apples', $product->fresh()->localizedValue('name', 'en'));
    }

    public function test_shop_does_not_keep_a_hidden_stock_filter_from_an_old_url(): void
    {
        Product::create(['name' => 'Sold out rice', 'slug' => 'rice', 'price' => '2.00', 'stock' => 0, 'is_active' => true]);
        $this->get('/browse?in_stock=1')->assertOk()->assertSee('Sold out rice')->assertDontSee('name="in_stock"', false);
    }

    public function test_english_search_and_explicit_item_requests_match_the_original_arabic_catalog(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $products = collect([
            ['name' => 'عصير راني برتقال', 'slug' => 'juice'],
            ['name' => 'شوكولاتة تركية بالحليب', 'slug' => 'chocolate'],
            ['name' => 'رقائق بطاطا', 'slug' => 'chips'],
            ['name' => 'بطاطا مجمدة', 'slug' => 'fries'],
        ])->map(fn ($data) => Product::create($data + ['stock' => 10, 'price' => '1.00', 'is_active' => true]));
        $this->get('/browse?search=chocolate')->assertOk()->assertSee('Turkish milk chocolate')->assertDontSee('Frozen fries');
        $this->getJson('/api/v1/products?search=chocolate')->assertJsonCount(1, 'data');
        $customer = User::factory()->create()->refresh();
        $this->actingAs($customer)->post('/smart-list', ['prompt' => 'Juice, chocolate and chips'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $list = SmartList::firstOrFail();
        $this->assertEqualsCanonicalizing($products->take(3)->pluck('id')->all(), $list->items()->pluck('product_id')->all());
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_customer_support_is_floating_and_cart_is_ready_for_automatic_saving(): void
    {
        $customer = User::factory()->create()->refresh();
        $product = Product::create(['name' => 'Rice', 'slug' => 'rice', 'price' => '2.00', 'stock' => 10, 'is_active' => true]);
        $this->actingAs($customer)->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee('class="floating-support"', false)
            ->assertSee('data-cart-quantity', false)->assertSee('data-cart-subtotal', false)
            ->assertSee('aria-label="Remove item"', false)->assertDontSee('Cash on delivery only');
        $id = $customer->cart->items()->firstOrFail()->id;
        $this->patchJson('/cart/items/'.$id, ['quantity' => 3])->assertNoContent();
        $this->getJson('/api/v1/cart')->assertJsonPath('subtotal_cents', 600)->assertJsonPath('quantity', 3);
        $this->patchJson('/cart/items/'.$id, ['quantity' => 100])->assertUnprocessable();
        $this->getJson('/api/v1/cart')->assertJsonPath('quantity', 3);
    }

    public function test_saved_results_localize_the_products_and_keep_the_owners_choices(): void
    {
        $customer = User::factory()->create()->refresh();
        $product = Product::create(['name' => 'تفاح أحمر', 'detail' => 'تفاح طازج ومقرمش · عبوة 1 كيلو', 'slug' => 'apples', 'price' => '1.50', 'stock' => 10, 'is_active' => true]);
        $list = SmartList::create(['user_id' => $customer->id, 'prompt' => 'Apples please', 'source' => 'ai']);
        $item = $list->items()->create(['product_id' => $product->id, 'name' => 'تفاح أحمر', 'detail' => 'تفاح', 'quantity' => 2, 'unit_price' => '1.50']);
        $this->actingAs($customer)->get('/results/'.$list->id)->assertOk()->assertSee('Red apples')->assertDontSee('تفاح');
        $this->post('/smart-lists/'.$list->id.'/choose', ['items' => [$item->id => ['id' => $item->id, 'quantity' => 2]]])->assertRedirect(route('cart'));
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 2]);
    }
}
