<?php

namespace Tests\Feature;

use App\Models\SmartList;
use App\Models\User;
use App\Services\SmartListTranslationService;
use App\Support\CatalogText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmartListTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_arabic_ingredients_display_in_english_without_placeholder_labels(): void
    {
        $user = User::factory()->create();
        $list = SmartList::create(['user_id' => $user->id, 'prompt' => 'مقلوبة', 'source' => 'ai']);
        foreach (['أرز بسمتي', 'دجاج كامل', 'قرنبيط', 'زيت نباتي', 'ملح', 'فلفل أسود', 'بهارات مشكلة', 'كركم', 'ثوم'] as $name) {
            $list->items()->create(['name' => $name, 'quantity' => 1]);
        }
        Http::preventStrayRequests();
        $this->actingAs($user)->get('/results/'.$list->id)->assertOk()
            ->assertSee('Basmati rice')->assertSee('Whole chicken')->assertSee('Cauliflower')
            ->assertSee('Vegetable oil')->assertSee('Black pepper')->assertSee('Mixed spices')
            ->assertSee('Turmeric')->assertSee('Garlic')->assertDontSee('Translation unavailable');
        Http::assertNothingSent();
        $this->assertDatabaseHas('smart_list_items', ['name' => 'أرز بسمتي']);
    }

    public function test_unknown_labels_are_translated_in_one_batch_and_cached(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'translations' => [['index' => 0, 'text' => 'Orange blossom water'], ['index' => 1, 'text' => 'Rose water']],
            ])]]],
        ])]);
        $service = app(SmartListTranslationService::class);
        $names = ['ماء زهر', 'ماء ورد'];
        $first = $service->names($names, 'en');
        $this->assertSame('Orange blossom water', $first['ماء زهر']);
        $this->assertSame('Rose water', $first['ماء ورد']);
        $this->assertSame($first, $service->names($names, 'en'));
        Http::assertSentCount(1);
    }

    public function test_unknown_english_label_can_be_translated_to_arabic(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'translations' => [['index' => 0, 'text' => 'ماء زهر']],
            ])]]],
        ])]);
        $this->assertSame('ماء زهر', app(SmartListTranslationService::class)->names(['Orange blossom water'], 'ar')['Orange blossom water']);
    }

    public function test_failed_translation_keeps_original_names_readable(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([], 503)]);
        $this->assertSame('ماء زهر', app(SmartListTranslationService::class)->names(['ماء زهر'], 'en')['ماء زهر']);
        $this->assertSame('اسم مكون غير معروف', CatalogText::translate('اسم مكون غير معروف', 'en'));
    }
}
