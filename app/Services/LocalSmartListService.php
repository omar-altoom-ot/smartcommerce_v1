<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Deterministic catalogue matcher used when no AI provider is configured.
 *
 * This is intentionally labelled as a demo in the UI: it never pretends to be
 * an AI response and it only ever returns real catalogue products.
 */
class LocalSmartListService
{
    public function makeList(string $prompt, Collection $products, ?int $servings = null): array
    {
        $haystack = Str::lower($prompt);
        $typeMatcher = app(ProductTypeMatcher::class);
        $recipes = [
            'منسف' => ['لحم غنم' => ['لحم غنم'], 'جميد' => ['جميد'], 'رز' => ['رز ', 'أرز'], 'لبن' => ['لبن صغير', 'لبن عائلي'], 'خبز شراك' => ['خبز شراك'], 'لوز' => ['لوز 100']],
            'مقلوبة' => ['دجاج' => ['صدر دجاج', 'دجاجة كاملة', 'أفخاذ دجاج'], 'رز' => ['رز ', 'أرز'], 'باذنجان' => ['باذنجان'], 'بطاطا' => ['بطاطا طازجة']],
            'مسخن' => ['دجاج' => ['صدر دجاج', 'أفخاذ دجاج'], 'خبز' => ['خبز عربي', 'خبز شراك'], 'بصل' => ['بصل'], 'زيت زيتون' => ['زيت زيتون'], 'سماق' => ['سماق']],
            'ملوخية' => ['ملوخية' => ['ملوخية'], 'دجاج' => ['صدر دجاج', 'دجاجة كاملة'], 'رز' => ['رز ', 'أرز'], 'ثوم' => ['ثوم'], 'ليمون' => ['ليمون']],
        ];
        $normalized = preg_replace('/[ًٌٍَُِّْ]/u', '', $haystack);
        $normalized = str_ireplace(['mansaf', 'maqluba', 'musakhan', 'molokhia'], array_keys($recipes), $normalized);
        foreach ($recipes as $dish => $ingredients) {
            if (! str_contains($normalized, $dish)) {
                continue;
            }
            $items = [];
            foreach ($ingredients as $name => $keywords) {
                $options = $products->filter(fn ($product) => $typeMatcher->matches($name, $product))->take(4);
                foreach ($options as $product) {
                    $items[] = ['name' => $name, 'product_id' => $product->id, 'detail' => $product->detail,
                        'quantity' => min($product->stock, max(1, (int) ceil(($servings ?? 4) / 4)))];
                }
                if ($options->isEmpty()) {
                    $items[] = ['name' => $name, 'product_id' => 0, 'detail' => '', 'quantity' => 1];
                }
            }
            return ['question' => '', 'items' => $items];
        }
        $request = preg_replace('/^(?:بدي|أريد|اريد|I want|I need)\s+/iu', '', trim($prompt));
        $names = preg_split('/\s*[,،]\s*و?\s*|\s+و\s*|\s+and\s+/iu', $request, -1, PREG_SPLIT_NO_EMPTY);
        $items = [];
        foreach ($names as $name) {
            $matches = $products->filter(fn ($product) => $typeMatcher->matches($name, $product))->take(5);
            foreach ($matches as $product) {
                $items[] = ['product_id' => $product->id, 'name' => $name,
                    'detail' => $product->detail ?? '', 'quantity' => 1];
            }
            if ($matches->isEmpty()) {
                $items[] = ['product_id' => 0, 'name' => $name, 'detail' => '', 'quantity' => 1];
            }
        }
        return ['question' => '', 'items' => $items];
    }
}
