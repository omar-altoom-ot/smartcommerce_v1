<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SmartList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmartListProductIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name): Product
    {
        return Product::create(['name' => $name, 'slug' => 'test-'.Product::count(), 'price' => 1, 'stock' => 100]);
    }

    private function response(array $content): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode($content)]]]];
    }

    public function test_multiple_direct_requests_only_match_the_actual_product_types(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        $correct = collect(['Basmati rice 1kg', 'Fresh milk 1L', 'Whole almonds 100g', 'Fresh chicken breast 1kg', 'Halloumi cheese 250g'])
            ->map(fn ($name) => $this->product($name));
        foreach (['Rice bread', 'Rice chips', 'Rice flour', 'Milk chocolate', 'Almond milk', 'Almond butter', 'Chicken stock', 'Chicken nuggets', 'Cheese sandwich', 'Cheese pasta'] as $name) $this->product($name);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'رز، حليب، لوز، دجاج، جبنة'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertEqualsCanonicalizing($correct->pluck('id')->all(), SmartList::firstOrFail()->items()->pluck('product_id')->all());
        Http::assertNothingSent();
    }

    public function test_semantically_wrong_ai_recipe_matches_are_shown_as_unavailable(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        $bread = $this->product('Brown rice bread');
        $stock = $this->product('Chicken stock cubes');
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response($this->response([
            'question' => '', 'ingredients' => ['رز', 'دجاج'], 'items' => [
                ['product_id' => $bread->id, 'name' => 'رز', 'detail' => '', 'quantity' => 1],
                ['product_id' => $stock->id, 'name' => 'دجاج', 'detail' => '', 'quantity' => 1],
            ],
        ]))]);
        $response = $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'مكونات مقلوبة', 'servings' => 4])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame(0, SmartList::firstOrFail()->items()->whereNotNull('product_id')->count());
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertViewHas('unavailable', fn ($items) => $items->contains('رز') && $items->contains('دجاج'));
    }

    public function test_local_mode_never_falls_back_to_an_unrelated_basket(): void
    {
        config(['services.openrouter.key' => '']);
        $this->product('Rice chips');
        $this->product('Milk chocolate');
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'رز، حليب'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame(0, SmartList::firstOrFail()->items()->whereNotNull('product_id')->count());
        Http::assertNothingSent();
    }

    public function test_an_unrecognized_request_receives_an_independent_identity_check(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        $product = $this->product('Dragon fruit body lotion');
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
            ->push($this->response(['question' => '', 'ingredients' => [], 'items' => [
                ['product_id' => $product->id, 'name' => 'Dragon fruit', 'detail' => '', 'quantity' => 1],
            ]]))
            ->push($this->response(['checks' => [['index' => 0, 'same_type' => false]]]))]);
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'Dragon fruit'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('smart_list_items', ['name' => 'Dragon fruit', 'product_id' => null]);
    }
}
