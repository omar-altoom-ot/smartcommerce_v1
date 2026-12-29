<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_basket_totals_and_removal_are_scoped_to_the_session(): void
    {
        $owner = \App\Models\User::factory()->create()->refresh();
        $other = \App\Models\User::factory()->create()->refresh();
        $product = Product::create(['name'=>'Rice', 'slug'=>'rice', 'price'=>'2.50', 'stock'=>5, 'is_active'=>true]);
        $this->getJson('/api/v1/cart')->assertUnauthorized();
        $this->actingAs($owner)->postJson('/api/v1/cart/add', [
            'product_id'=>$product->id, 'quantity'=>2, 'price'=>0,
        ])->assertNoContent();
        $id = $this->getJson('/api/v1/cart')->assertOk()->assertJsonPath('subtotal_cents', 500)->json('items.0.id');
        $this->actingAs($other)->deleteJson('/api/v1/cart/remove/'.$id)->assertNotFound();
        $this->actingAs($owner)->deleteJson('/api/v1/cart/remove/'.$id)->assertNoContent();
        $this->getJson('/api/v1/cart')->assertJsonPath('quantity', 0);
    }

    public function test_catalog_localization_and_cross_language_search_keep_one_product(): void
    {
        $category = Category::create(['name' => 'Rice', 'slug' => 'rice']);
        $category->translations()->create(['locale' => 'ar', 'name' => 'أرز']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Basmati rice',
            'slug' => 'basmati-rice',
            'price' => '2.50',
            'stock' => 12,
            'is_active' => true,
        ]);
        $product->translations()->create(['locale' => 'ar', 'name' => 'أرز بسمتي']);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson('/api/v1/products?search=Basmati')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'أرز بسمتي')
            ->assertJsonPath('data.0.id', $product->id);

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/products?search=بسمتي')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Basmati rice')
            ->assertJsonPath('data.0.price', '2.50');
    }

    public function test_guest_can_submit_contact_api(): void
    {
        $this->postJson('/api/v1/contact', [
            'name' => 'Guest', 'email' => 'guest@example.test', 'message' => 'A valid message here.',
        ])->assertCreated();
    }

    public function test_home_api_returns_catalog_sections(): void
    {
        $category = Category::create(['name' => 'Rice', 'slug' => 'rice']);
        Product::create([
            'category_id' => $category->id, 'name' => 'Rice bag', 'slug' => 'rice-bag',
            'price' => '1.25', 'stock' => 3, 'is_active' => true, 'is_featured' => true,
        ]);

        $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonPath('categories.0.name', 'Rice')
            ->assertJsonPath('featured.0.name', 'Rice bag')
            ->assertJsonPath('new_arrivals.0.price', '1.25');
    }
}
