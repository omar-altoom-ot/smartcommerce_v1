<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\UiIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemanticIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_catalog_icons_describe_the_product_without_overwriting_custom_images(): void
    {
        $product = Product::create(['name' => 'شوكولاتة تركية بالحليب', 'slug' => 'chocolate', 'price' => '1.00', 'stock' => 5, 'image_url' => '/images/demo/pantry.svg']);
        $this->assertStringEndsWith('/catalog-icons/chocolate.svg', $product->imageUrl());
        $this->assertSame('/images/demo/pantry.svg', $product->fresh()->image_url);
        $product->name = 'شوكولاتة تركية بالبندق';
        $this->assertStringEndsWith('/catalog-icons/chocolate.svg', $product->imageUrl());
        $product->name = 'كوسا 1 كيلو';
        $this->assertStringEndsWith('/catalog-icons/courgette.svg', $product->imageUrl());
        $product->name = 'عصير راني تفاح 200 مل';
        $this->assertStringEndsWith('/catalog-icons/cup-straw.svg', $product->imageUrl());
        $product->image_url = '/uploads/products/my-photo.jpg';
        $this->assertStringEndsWith('/uploads/products/my-photo.jpg', $product->imageUrl());
        $product->image_url = 'https://example.test/custom.jpg';
        $this->assertSame('https://example.test/custom.jpg', $product->imageUrl());
    }

    public function test_every_literal_template_icon_exists_and_unknown_icons_never_look_like_success(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! $file->isFile() || !str_ends_with($file->getFilename(), '.php')) continue;
            preg_match_all("/'(?:name|icon)'\\s*=>\\s*'([^']+)'/", file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $name) {
                $this->assertNotSame('circle-help', UiIcon::resolve($name), $file->getPathname().' uses unknown icon '.$name);
            }
        }
        $this->assertSame('circle-help', UiIcon::resolve('an-unknown-icon'));
        $this->assertTrue(UiIcon::directional('arrow-right'));
        $this->assertFalse(UiIcon::directional('cart'));
    }

    public function test_category_and_customer_navigation_icons_match_their_functions(): void
    {
        $this->assertSame('milk', (new Category(['slug' => 'dairy']))->iconName());
        $this->assertSame('cup-straw', (new Category(['slug' => 'drinks']))->iconName());
        $this->assertSame('wheat', (new Category(['slug' => 'pantry']))->iconName());
        $customer = User::factory()->create()->refresh();
        $this->actingAs($customer)->get('/dashboard')->assertOk()
            ->assertSee('data-icon="bell"', false)
            ->assertSee('data-icon="headset"', false)
            ->assertSee('data-icon="basket"', false)
            ->assertSee('data-icon="clipboard-list"', false);
    }

    public function test_admin_navigation_uses_categories_and_notifications_instead_of_price_tags_and_chat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('data-icon="categories"', false)
            ->assertSee('data-icon="review"', false)
            ->assertSee('data-icon="bell"', false)
            ->assertSee('data-icon="settings"', false);
    }
}
