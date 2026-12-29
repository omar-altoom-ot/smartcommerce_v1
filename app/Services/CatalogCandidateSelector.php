<?php

namespace App\Services;

use Illuminate\Support\Collection;

class CatalogCandidateSelector
{
    public function select(Collection $products, array $terms, int $limit): Collection
    {
        $index = $products->map(fn ($product) => [
            'product' => $product,
            'name' => $this->normalize($product->name.' '.$product->translations->pluck('name')->implode(' ')),
            'detail' => $this->normalize(mb_substr((string) $product->detail, 0, 1500)),
            'category' => $this->normalize($product->category?->name ?? ''),
            'category_slug' => $product->category?->slug,
        ]);
        $typeMatcher = app(ProductTypeMatcher::class);
        $rankings = [];
        foreach (array_unique($terms) as $term) {
            $query = $this->normalize($term);
            $tokens = array_values(array_unique(explode(' ', $query)));
            $tokens = array_filter($tokens, fn ($token) => mb_strlen($token) > 1);
            if (! $tokens) continue;
            $rankings[] = $index->map(function ($entry) use ($query, $tokens, $term, $typeMatcher) {
                if (! $typeMatcher->compatible($term, $entry['product'])) return ['product' => $entry['product'], 'score' => 0];
                $nameWords = explode(' ', $entry['name']);
                $nameHits = count(array_intersect($tokens, $nameWords));
                $detailHits = count(array_intersect($tokens, explode(' ', $entry['detail'])));
                $categoryHits = count(array_intersect($tokens, explode(' ', $entry['category'])));
                $score = $nameHits * 20 + $detailHits + $categoryHits * 2;
                // A tomato itself ranks ahead of bread or paste mentioning tomato.
                $score += $nameHits / max(1, count($nameWords)) * 40;
                if ($nameHits === count($tokens)) $score += 80;
                if ($query !== '' && str_contains(' '.$entry['name'].' ', ' '.$query.' ')) $score += 100;
                if (count($tokens) === 1 && $nameHits > 0) {
                    $preferred = match (reset($tokens)) {
                        'chicken', 'beef', 'lamb', 'veal', 'meat' => ['meat', 'poultry-meat-seafood'],
                        'tomato', 'onion', 'potato', 'eggplant', 'garlic', 'carrot', 'lemon', 'cucumber', 'apple', 'orange' => ['fresh', 'fruit-veg'],
                        'cheese', 'labneh', 'yogurt', 'milk', 'butter', 'egg' => ['dairy', 'dairy-eggs', 'milk'],
                        default => [],
                    };
                    if (in_array($entry['category_slug'], $preferred, true)) $score += 50;
                }
                return ['product' => $entry['product'], 'score' => $score];
            })->filter(fn ($entry) => $entry['score'] > 0)->sortByDesc('score')->values();
        }

        // Take turns across ingredients so one popular type cannot fill the budget.
        $selected = collect();
        for ($position = 0; $selected->count() < $limit; $position++) {
            $hasMore = false;
            foreach ($rankings as $ranking) {
                if (! isset($ranking[$position])) continue;
                $hasMore = true;
                $product = $ranking[$position]['product'];
                $selected->put($product->id, $product);
                if ($selected->count() >= $limit) break;
            }
            if (! $hasMore) break;
        }
        return $selected;
    }

    public function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
        $text = str_replace(['رقائق البطاطا', 'رقائق بطاطا', 'رقائق البطاطس', 'رقائق بطاطس'], 'chips', $text);
        $text = str_replace(['حليب بالشوكولاته', 'حليب شوكولاته'], 'chocolate milk', $text);
        $text = str_replace('full chicken', 'whole chicken', $text);
        $aliases = [
            'tomatoes' => 'tomato', 'potatoes' => 'potato', 'strawberries' => 'strawberry',
            'radishes' => 'radish', 'broccolli' => 'broccoli',
            'ابيض' => 'white', 'بيضاء' => 'white', 'احمر' => 'red', 'حمراء' => 'red', 'اخضر' => 'green', 'خضراء' => 'green',
            'كاكاو' => 'cocoa', 'قليل' => 'low', 'دسم' => 'fat',
            'كامل' => 'whole', 'كامله' => 'whole', 'قرنبيط' => 'cauliflower', 'زهره' => 'cauliflower',
            'ارز' => 'rice', 'رز' => 'rice', 'دجاج' => 'chicken', 'لحمه' => 'meat', 'لحم' => 'meat',
            'غنم' => 'lamb', 'خروف' => 'lamb', 'بقري' => 'beef', 'بقر' => 'beef', 'عجل' => 'veal',
            'جميد' => 'jameed', 'حليب' => 'milk', 'لبن' => 'yogurt', 'زبادي' => 'yogurt', 'yoghurt' => 'yogurt',
            'لبنه' => 'labneh', 'labaneh' => 'labneh', 'جبنه' => 'cheese', 'جبن' => 'cheese',
            'حلوم' => 'halloumi', 'حلومي' => 'halloumi',
            'شراك' => 'shrak', 'تورتيلا' => 'tortilla',
            'بيض' => 'egg', 'eggs' => 'egg', 'خبز' => 'bread', 'توست' => 'toast',
            'زيت' => 'oil', 'زيتون' => 'olive', 'زبده' => 'butter', 'سمنه' => 'ghee',
            'لوز' => 'almond', 'بصل' => 'onion', 'بطاطا' => 'potato', 'بطاطس' => 'potato',
            'باذنجان' => 'eggplant', 'بندوره' => 'tomato', 'طماطم' => 'tomato', 'ثوم' => 'garlic',
            'ليمون' => 'lemon', 'خيار' => 'cucumber', 'جزر' => 'carrot', 'ملوخيه' => 'molokhia',
            'عصير' => 'juice', 'شوكولاته' => 'chocolate', 'شيبس' => 'chips', 'crisps' => 'chips',
            'ماء' => 'water', 'مياه' => 'water', 'شاي' => 'tea', 'قهوه' => 'coffee',
            'فراوله' => 'strawberry', 'تفاح' => 'apple', 'برتقال' => 'orange',
            'سمك' => 'fish', 'سلمون' => 'salmon', 'جمبري' => 'shrimp', 'روبيان' => 'shrimp',
            'مجمد' => 'frozen', 'مجمده' => 'frozen', 'طازج' => 'fresh', 'طازجه' => 'fresh',
            'طحين' => 'flour', 'دقيق' => 'flour', 'شوفان' => 'oat', 'صويا' => 'soy',
            'موزاريلا' => 'mozzarella', 'شيدر' => 'cheddar', 'فيتا' => 'feta',
            'مربى' => 'jam', 'مربي' => 'jam', 'عسل' => 'honey', 'سكر' => 'sugar', 'ملح' => 'salt',
            'بسكويت' => 'biscuit', 'كوكيز' => 'cookie', 'ويفر' => 'wafer', 'كيك' => 'cake',
            'كريمه' => 'cream', 'قشطه' => 'cream', 'سمن' => 'ghee',
            'معكرونه' => 'pasta', 'مكرونه' => 'pasta', 'باستا' => 'pasta', 'عدس' => 'lentil',
            'فاصوليا' => 'bean', 'بازيلا' => 'pea', 'بازلاء' => 'pea', 'ذره' => 'corn',
            'سبانخ' => 'spinach', 'خس' => 'lettuce', 'فطر' => 'mushroom', 'كوسا' => 'zucchini',
            'كاجو' => 'cashew', 'فستق' => 'pistachio', 'مكسرات' => 'nuts', 'تمر' => 'date',
            'بسمتي' => 'basmati', 'مصري' => 'egyptian', 'صغير' => 'small', 'صغيره' => 'small',
            'كاسات' => 'cup', 'كاس' => 'cup', 'اكواب' => 'cup', 'كوب' => 'cup',
            'ملاعق' => 'spoon', 'ملعقه' => 'spoon', 'شوك' => 'fork', 'شوكه' => 'fork',
            'سكين' => 'knife', 'سكاكين' => 'knife', 'صحن' => 'plate', 'صحون' => 'plate', 'اطباق' => 'plate',
            'بلاستك' => 'plastic', 'بلاستيك' => 'plastic', 'بلاستيكي' => 'plastic', 'بلاستيكيه' => 'plastic',
            'فشار' => 'popcorn', 'منظف' => 'cleaner', 'صابون' => 'soap', 'شامبو' => 'shampoo',
        ];
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_map(function ($word) use ($aliases) {
            $word = preg_replace('/^ال(?=\p{Arabic})/u', '', $word);
            if (str_starts_with($word, 'بال') && isset($aliases[mb_substr($word, 3)])) $word = mb_substr($word, 3);
            if (isset($aliases[$word])) return $aliases[$word];
            return preg_match('/^[a-z]{3,}s$/', $word) && ! preg_match('/(?:ss|us)$/', $word) ? substr($word, 0, -1) : $word;
        }, $words));
    }
}
