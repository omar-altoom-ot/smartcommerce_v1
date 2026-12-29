<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SmartList;
use App\Models\User;
use App\Services\CatalogCandidateSelector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmartListCatalogSearchTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, array $extra = []): Product
    {
        return Product::create($extra + [
            'name' => $name, 'slug' => 'item-'.Product::count(), 'price' => 2, 'stock' => 100, 'is_active' => true,
        ]);
    }

    private function response(array $content): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode($content)]]]];
    }

    public function test_direct_matching_finds_products_after_the_first_100_without_external_calls(): void
    {
        for ($i = 0; $i < 120; $i++) $this->product('Unrelated soap '.$i);
        $juice = $this->product('Rani Orange Juice');
        $chocolate = $this->product('Chocolate bar');
        $chips = $this->product('Chips salted');
        $this->product('Chocolate sold out', ['stock' => 0]);
        $this->product('Chocolate inactive', ['is_active' => false]);
        config(['services.openrouter.key' => 'test-key']);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'Juice, chocolate and chips'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertEqualsCanonicalizing([$juice->id, $chocolate->id, $chips->id], SmartList::firstOrFail()->items()->pluck('product_id')->all());
        Http::assertNothingSent();
    }

    public function test_recipe_search_selects_relevant_products_across_the_full_catalog(): void
    {
        for ($i = 0; $i < 120; $i++) $this->product('Unrelated soap '.$i);
        for ($i = 0; $i < 15; $i++) $this->product('Chicken breast brand '.$i);
        $rice = $this->product('Basmati rice 1kg');
        $eggplant = $this->product('Fresh eggplant');
        $inactive = $this->product('Rice unavailable', ['is_active' => false]);
        config(['services.openrouter.key' => 'test-key', 'services.openrouter.max_catalog' => 6]);
        Http::preventStrayRequests();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
            ->push($this->response(['question' => '', 'terms' => ['chicken', 'rice', 'eggplant']]))
            ->push($this->response(['question' => '', 'ingredients' => ['rice', 'eggplant'], 'items' => [
                ['product_id' => $rice->id, 'name' => 'rice', 'detail' => '', 'quantity' => 2],
                ['product_id' => $eggplant->id, 'name' => 'eggplant', 'detail' => '', 'quantity' => 1],
            ]]))]);
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'Maqluba for 4 people', 'servings' => 4])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        Http::assertSentCount(2);
        $payload = Http::recorded()[1][0]->data();
        $catalog = collect(json_decode($payload['messages'][1]['content'], true)['catalog']);
        $this->assertLessThanOrEqual(6, $catalog->count());
        $this->assertContains($rice->id, $catalog->pluck('id'));
        $this->assertContains($eggplant->id, $catalog->pluck('id'));
        $this->assertNotContains($inactive->id, $catalog->pluck('id'));
        $this->assertFalse($catalog->contains(fn ($product) => str_contains($product['name'], 'soap')));
        $this->assertDatabaseHas('smart_list_items', ['product_id' => $rice->id, 'quantity' => 2]);
    }

    public function test_arabic_ingredient_search_matches_english_names_and_translations(): void
    {
        $cheese = $this->product('Halloumi cheese');
        $chicken = $this->product('Chicken breasts');
        $this->product('Soap');
        $products = Product::with(['translations', 'category.translations'])->get();
        $selected = app(CatalogCandidateSelector::class)->select($products, ['جبنة', 'الدجاج'], 2);
        $this->assertEqualsCanonicalizing([$cheese->id, $chicken->id], $selected->pluck('id')->all());
    }

    public function test_recipe_question_does_not_create_a_list_or_send_a_catalog(): void
    {
        for ($i = 0; $i < 101; $i++) $this->product('Rice '.$i);
        config(['services.openrouter.key' => 'test-key']);
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response($this->response([
            'question' => 'How many people?', 'terms' => [],
        ]))]);
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => 'Kabsa'])
            ->assertRedirect('/ai-shop')->assertSessionHas('question', 'How many people?');
        $this->assertDatabaseCount('smart_lists', 0);
        Http::assertSentCount(1);
    }

    public function test_remote_results_cannot_select_an_unoffered_product_from_the_full_database(): void
    {
        $soap = $this->product('Soap');
        $rice = $this->product('Rice 1kg');
        config(['services.openrouter.key' => 'test-key', 'services.openrouter.max_catalog' => 1]);
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
            ->push($this->response(['question' => '', 'terms' => ['rice']]))
            ->push($this->response(['question' => '', 'ingredients' => [], 'items' => [
                ['product_id' => $rice->id, 'name' => 'Rice', 'detail' => '', 'quantity' => 1],
                ['product_id' => $soap->id, 'name' => 'Invented match', 'detail' => '', 'quantity' => 1],
            ]]))]);
        $this->actingAs(User::factory()->create())->post('/smart-list', ['prompt' => '2 packs of rice'])
            ->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('smart_list_items', ['product_id' => $rice->id]);
        $this->assertDatabaseMissing('smart_list_items', ['product_id' => $soap->id]);
    }

    public function test_search_does_not_fill_an_empty_match_with_arbitrary_products(): void
    {
        $this->product('Soap');
        $products = Product::with(['translations', 'category.translations'])->get();
        $this->assertCount(0, app(CatalogCandidateSelector::class)->select($products, ['salmon'], 100));
    }

    public function test_plain_ingredients_rank_above_prepared_products_that_mention_them(): void
    {
        $pantry = \App\Models\Category::create(['name' => 'Pantry', 'slug' => 'pantry']);
        $fresh = \App\Models\Category::create(['name' => 'Fresh', 'slug' => 'fresh']);
        $this->product('Tomato paste ready to cook', ['category_id' => $pantry->id, 'detail' => 'Rich fresh tomato flavor.']);
        $tomato = $this->product('Tomato 1kg', ['category_id' => $fresh->id]);
        $products = Product::with(['translations', 'category.translations'])->get();
        $this->assertSame($tomato->id, app(CatalogCandidateSelector::class)->select($products, ['بندورة'], 1)->first()->id);
    }

    public function test_exact_mansaf_request_on_the_supplied_catalog_shows_real_ingredients_and_missing_items(): void
    {
        $this->artisan('catalog:import-smartcommerce')->assertSuccessful();
        config(['services.openrouter.key' => 'test-key']);
        Http::preventStrayRequests();
        $response = $this->actingAs(User::factory()->create())
            ->withUnencryptedCookie('smartcommerce-language', 'ar')
            ->post('/smart-list', ['prompt' => 'بدي مكونات منسف لـ٤ أشخاص'])
            ->assertRedirect()->assertSessionDoesntHaveErrors()->assertSessionMissing('question');
        $list = SmartList::with('items.product')->firstOrFail();
        $this->assertEqualsCanonicalizing(['رز', 'خبز شراك', 'سمنة', 'لوز'], $list->items->whereNull('product_id')->pluck('name')->all());
        $matches = $list->items->whereNotNull('product_id');
        $this->assertNotEmpty($matches);
        foreach ($matches as $item) {
            $this->assertContains($item->name, ['لحم غنم', 'جميد']);
            $this->assertMatchesRegularExpression('/lamb|jameed/i', $item->product->name);
            $this->assertSame(1, (int) $item->quantity);
        }
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertViewHas('unavailable', fn ($missing) => $missing->contains('رز') && $missing->contains('خبز شراك') && $missing->contains('سمنة') && $missing->contains('لوز'))
            ->assertSee('Boneless Imported Lamb Meat 1kg')
            ->assertSee('Al Kasih Jameed')
            ->assertDontSee('Reef Brown Rice Bread')
            ->assertDontSee('Livity Salsa')
            ->assertDontSee('Vine Leaves Stuffed with Rice');
        Http::assertNothingSent();
    }
}
