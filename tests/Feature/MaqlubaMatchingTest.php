<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SmartList;
use App\Models\User;
use App\Services\ProductTypeMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MaqlubaMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_maqluba_recovers_available_whole_chicken_and_cauliflower_from_the_full_catalog(): void
    {
        $this->artisan('catalog:import-smartcommerce')->assertSuccessful();
        config(['services.openrouter.key' => 'test-key', 'services.openrouter.max_catalog' => 2]);
        $ingredients = ['أرز بسمتي', 'دجاج كامل', 'باذنجان', 'قرنبيط', 'بصل', 'ثوم'];
        $response = fn ($data) => ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode($data)]]]];
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
            // Deliberately omit chicken and cauliflower from the small candidate payload.
            ->push($response(['question' => '', 'terms' => ['onion']]))
            ->push($response(['question' => '', 'ingredients' => $ingredients,
                'items' => array_map(fn ($name) => ['product_id' => 0, 'name' => $name, 'detail' => '', 'quantity' => 1], $ingredients),
            ]))]);
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'بدي مكونات مقلوبة لـ٤ أشخاص', 'servings' => 4])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $list = SmartList::with('items.product')->firstOrFail();
        $this->assertSame(['أرز بسمتي'], $list->items->whereNull('product_id')->pluck('name')->values()->all());
        foreach (['دجاج كامل', 'قرنبيط', 'باذنجان', 'بصل', 'ثوم'] as $name) {
            $matches = $list->items->where('name', $name)->whereNotNull('product_id');
            $this->assertNotEmpty($matches, $name);
            foreach ($matches as $item) {
                $this->assertTrue(app(ProductTypeMatcher::class)->matches($name, $item->product));
            }
        }
        $chicken = $list->items->firstWhere('name', 'دجاج كامل')->product;
        $this->assertStringContainsString('Whole', $chicken->name);
        $this->assertStringContainsString('Cauliflower', $list->items->firstWhere('name', 'قرنبيط')->product->name);
        Http::assertSentCount(2);
    }

    public function test_whole_chicken_does_not_match_breast_cuts_and_cauliflower_does_not_match_broccoli(): void
    {
        $matcher = app(ProductTypeMatcher::class);
        foreach ([['دجاج كامل', 'Whole Fresh Chicken 1.1kg', true],
            ['دجاج كامل', 'Chicken Breast 500g', false],
            ['قرنبيط', 'Bustan Cauliflower - Jordan, 1 Piece', true],
            ['قرنبيط', 'Broccoli 500g', false]] as [$request, $name, $expected]) {
            $product = new Product(['name' => $name]);
            $product->setRelation('translations', collect());
            $product->setRelation('category', null);
            $this->assertSame($expected, $matcher->matches($request, $product));
        }
    }
}
