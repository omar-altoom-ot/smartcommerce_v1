<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartCommerceCatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplied_catalog_is_classified_and_imported_without_duplicates(): void
    {
        $user = User::factory()->create();
        $this->artisan('catalog:import-smartcommerce', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('products', 0);
        $this->artisan('catalog:import-smartcommerce')->assertSuccessful();
        $this->assertDatabaseCount('products', 1311);
        $this->assertDatabaseCount('categories', 10);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $source = json_decode(file_get_contents(database_path('data/SmartCommerce.json')), true);
        $categoryIds = Category::pluck('id', 'slug');
        foreach ($source['products'] as $product) {
            $category = $product['category_slug'];
            $subcategory = $product['subcategory_slug'];
            if ($category === 'deli' && $subcategory === 'cheese-labneh') {
                $category = 'dairy';
                $subcategory = preg_match('/labneh|labaneh|labane/i', $product['name']) ? 'yoghurts-labneh' : 'cheese';
            }
            if ($product['name'] === 'Nabil Green Beans Cut, 400g') {
                $category = 'frozen-food';
                $subcategory = 'fruit-and-veg';
            }
            $this->assertDatabaseHas('products', [
                'slug' => $product['slug'], 'name' => $product['name'],
                'category_id' => $categoryIds[$category], 'subcategory_slug' => $subcategory,
                'image_url' => $product['image_url'], 'price' => round($product['price'], 2), 'stock' => 100,
            ]);
        }
        foreach (Category::all() as $category) {
            $this->assertStringStartsWith('https://', $category->imageUrl());
            $this->assertNotEmpty(json_decode($category->subcategories, true));
            $this->get('/category/'.$category->slug)->assertOk();
        }
        $this->artisan('catalog:import-smartcommerce')->assertSuccessful();
        $this->assertDatabaseCount('products', 1311);
        $this->assertDatabaseCount('categories', 10);
    }
}
