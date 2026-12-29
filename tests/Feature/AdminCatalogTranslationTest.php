<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_is_admin_only_and_never_auto_saved(): void
    {
        config(['services.openrouter.key' => 'test']);
        \Illuminate\Support\Facades\Http::fake(['https://openrouter.ai/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [['message' => ['content' => '{"name":"أرز","detail":"1 كغ"}']]],
        ])]);
        $path = '/api/v1/admin/translations/draft';
        $input = ['type'=>'product', 'target'=>'ar', 'name'=>'Rice', 'detail'=>'1 kg'];
        $this->actingAs(User::factory()->create()->refresh())->postJson($path, $input)->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'admin']))->postJson($path, $input)
            ->assertOk()->assertJsonPath('name', 'أرز');
        $this->assertDatabaseCount('product_translations', 0);
    }

    public function test_admin_can_save_bilingual_catalog_fields_without_changing_identity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/categories', [
            'name' => 'Rice',
            'translations' => [
                'en' => ['name' => 'Rice'],
                'ar' => ['name' => 'أرز'],
            ],
        ])->assertOk();
        $category = Category::query()->firstOrFail();

        $this->postJson('/api/admin/products', [
            'name' => 'Basmati rice', 'category_id' => $category->id,
            'price' => '2.50', 'stock' => 12,
            'translations' => [
                'en' => ['name' => 'Basmati rice', 'detail' => 'One kilogram'],
                'ar' => ['name' => 'أرز بسمتي', 'detail' => 'كيلوغرام واحد'],
            ],
        ])->assertOk();

        $product = Product::query()->firstOrFail();
        $this->assertSame('Basmati rice', $product->name);
        $this->assertSame('أرز بسمتي', $product->translations()->where('locale', 'ar')->firstOrFail()->name);

        $this->patchJson('/api/admin/products/'.$product->id, [
            'price' => '2.50', 'stock' => 12, 'is_active' => true,
            'translations' => ['ar' => ['name' => 'أرز بسمتي فاخر']],
        ])->assertOk();

        $this->assertSame($product->id, $product->fresh()->id);
        $this->assertSame('أرز بسمتي فاخر', $product->translations()->where('locale', 'ar')->firstOrFail()->name);
        $this->assertSame('Basmati rice', $product->translations()->where('locale', 'en')->firstOrFail()->name);
    }
}
