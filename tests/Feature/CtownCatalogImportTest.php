<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CtownCatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_replaces_old_catalog_and_preserves_every_supplied_product(): void
    {
        $category = Category::create(['name' => 'Old category', 'slug' => 'old-category']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Old product', 'slug' => 'old-product', 'price' => 2, 'stock' => 5]);
        $this->artisan('catalog:import-ctown', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $this->artisan('catalog:import-ctown', ['--replace' => true])->assertSuccessful();
        $this->assertDatabaseCount('products', 1311);
        $this->assertDatabaseCount('categories', 27);
        $this->assertDatabaseMissing('products', ['slug' => 'old-product']);
        $this->assertDatabaseMissing('categories', ['slug' => 'old-category']);
        $data = json_decode(file_get_contents(database_path('data/ctown-catalog.json')), true);
        $classification = json_decode(file_get_contents(database_path('data/ctown-classification.json')), true);
        $categoryIds = Category::pluck('id', 'slug');
        foreach ($data['products'] as $source) {
            $assignment = $classification[$source['id']];
            $this->assertDatabaseHas('products', [
                'name' => $source['title'], 'image_url' => $source['image'],
                'price' => round($source['price'], 2), 'stock' => 100,
                'category_id' => $categoryIds[$assignment['categorySlug']],
                'subcategory_slug' => $assignment['subcategorySlug'],
            ]);
        }
        $this->assertSame(0, DB::table('products')->whereNull('category_id')->count());
        $category = Category::where('slug', 'fruit-veg')->firstOrFail();
        $this->assertSame($data['categories'][0]['imageUrl'], $category->imageUrl());
        $this->assertCount(4, json_decode($category->subcategories, true));
    }

    public function test_category_pages_and_api_only_return_their_assigned_products(): void
    {
        $this->artisan('catalog:import-ctown', ['--replace' => true])->assertSuccessful();
        foreach (Category::has('products')->get() as $category) {
            $response = $this->get('/category/'.$category->slug)->assertOk();
            $products = $response->viewData('products');
            $this->assertSame($category->products()->count(), $products->total());
            foreach ($products as $product) {
                $this->assertSame($category->id, $product->category_id);
            }
        }
        $category = Category::where('slug', 'fruit-veg')->firstOrFail();
        $response = $this->get('/category/fruit-veg?subcategory=fresh-fruit')->assertOk();
        $products = $response->viewData('products');
        $this->assertGreaterThan(0, $products->total());
        foreach ($products as $product) {
            $this->assertSame($category->id, $product->category_id);
            $this->assertSame('fresh-fruit', $product->subcategory_slug);
        }
        $this->getJson('/api/v1/products?category='.$category->id.'&subcategory=fresh-fruit')
            ->assertOk()->assertJsonPath('data.0.subcategory_slug', 'fresh-fruit');
        $this->artisan('catalog:import-ctown', ['--classify-only' => true])->assertSuccessful();
        $this->assertSame(0, Product::where('stock', '!=', 100)->count());
        $this->assertSame(0, Product::whereNull('subcategory_slug')->count());
    }

    public function test_misplaced_items_are_classified_by_product_type_and_stock_is_preserved(): void
    {
        $this->artisan('catalog:import-ctown', ['--replace' => true])->assertSuccessful();
        $examples = [
            'coffee-tea' => 'Teekanne Pineapple & Mango Cold Brew Tea Bags, 18x2.5g',
            'personal-care' => 'Wakley Moisturizing Gel for Face and Body Olivera, 300ml',
            'canned-jarred' => 'Zalloum Green Peas Can, 380g',
            'dairy-eggs' => 'Hammoudeh Halloumi Light Cheese, 250g',
            'snacks-chocolate' => 'Gullon Diet Nature, 216g',
            'cooking-baking' => 'Al Rabie Awal Qatfa Tomato Paste Ready To Cook, 8x135g',
        ];
        foreach ($examples as $slug => $name) {
            $product = Product::where('name', $name)->firstOrFail();
            $this->assertSame($slug, $product->category->slug);
        }
        $product = Product::where('name', $examples['personal-care'])->firstOrFail();
        $product->update(['stock' => 73, 'category_id' => Category::where('slug', 'dairy-eggs')->value('id')]);
        $this->artisan('catalog:import-ctown', ['--classify-only' => true])->assertSuccessful();
        $this->assertSame(73, $product->fresh()->stock);
        $this->assertSame('personal-care', $product->fresh()->category->slug);
    }

    public function test_new_supplied_catalog_uses_reviewed_types_and_stock_of_100(): void
    {
        $path = database_path('data/smartcommerce_catalog.json');
        $this->artisan('catalog:import-ctown', ['--file' => $path, '--replace' => true])->assertSuccessful();
        $data = json_decode(file_get_contents($path), true);
        $classification = json_decode(file_get_contents(database_path('data/ctown-classification.json')), true);
        $categoryIds = Category::pluck('id', 'slug');
        $this->assertDatabaseCount('products', count($data['products']));
        foreach ($data['products'] as $source) {
            $assignment = $classification[$source['id']];
            $this->assertDatabaseHas('products', [
                'name' => $source['title'], 'image_url' => $source['image'],
                'price' => round($source['price'], 2), 'stock' => 100,
                'category_id' => $categoryIds[$assignment['categorySlug']],
                'subcategory_slug' => $assignment['subcategorySlug'],
            ]);
        }
    }
}
