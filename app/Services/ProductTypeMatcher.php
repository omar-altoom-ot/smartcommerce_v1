<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/** Identity checks use product titles, never ingredients mentioned in descriptions. */
class ProductTypeMatcher
{
    private const PARENTS = [
        'lamb' => ['meat'], 'beef' => ['meat'], 'veal' => ['meat'],
        'salmon' => ['fish', 'seafood'], 'tuna' => ['fish', 'seafood'], 'fish' => ['seafood'], 'shrimp' => ['seafood'],
        'almond' => ['nuts'], 'cashew' => ['nuts'], 'walnut' => ['nuts'], 'pistachio' => ['nuts'],
        'toast' => ['bread'], 'tortilla' => ['bread'], 'shrak' => ['bread'], 'bun' => ['bread'],
        'olive-oil' => ['oil'], 'sunflower-oil' => ['oil'], 'corn-oil' => ['oil'],
        'halloumi' => ['cheese'], 'mozzarella' => ['cheese'], 'cheddar' => ['cheese'], 'feta' => ['cheese'],
    ];

    // Specific manufactured products precede the ingredients used to make them.
    private const TYPES = [
        'moisturizer' => 'moisturi[sz]\w*|lotion|soothing gel|aloe vera gel|مرطب|ترطيب',
        'body-oil' => '(?:body|hair|face|massage) oil|oil (?:جسم|شعر|بشره)',
        'shampoo' => 'shampoo|شامبو', 'conditioner' => 'conditioner|بلسم',
        'toothpaste' => 'toothpaste|معجون اسنان', 'deodorant' => 'deodorant|مزيل عرق',
        'detergent' => 'detergent|laundry|مسحوق غسيل|منظف ملابس',
        'dishwashing' => 'dishwash\w*|dish soap|سائل جلي',
        'cleaner' => 'disinfect\w*|cleaner|منظف|معقم', 'soap' => 'soap|صابون',
        'diaper' => 'diaper|napp\w*|حفاض\w*', 'wipe' => 'wipe|مناديل مبلله',
        'tissue' => 'tissue|paper towel|مناديل|ورق مطبخ', 'trash-bag' => 'garbage bag|trash bag|اكياس نفايات',
        'glove' => 'glove|قفاز\w*|كفوف',
        'soup' => 'soup|شوربه|حساء', 'noodles' => 'noodle|ramen|نودلز|اندومي',
        'stock' => 'stock|broth|bouillon|مرق|مرقه',
        'spoon' => 'spoon|ملاعق|ملعقه', 'fork' => 'fork|شوك|شوكه',
        'knife' => 'knife|knive|سكين|سكاكين', 'cup' => 'cup|كاس|كاسات|كوب|اكواب',
        'plate' => 'plate|صحون|صحن|طبق|اطباق',
        'stuffed-leaves' => 'vine leave|grape leave|ورق عنب',
        'pasta' => 'pasta|macaroni|spaghetti|penne|tortellini|ravioletti|معكرونه|مكرونه|باستا',
        'sandwich' => 'sandwich|sandwhich|ساندويش|ساندويتش', 'pizza' => 'pizza|بيتزا',
        'samosa' => 'samb\w*|samosa|سمبوس\w*', 'kibbeh' => 'kubb\w*|kibb\w*|kebb\w*|كبه|كباب بطاطا',
        'pastry-sheet' => 'pastry sheet|filo|sambosa leave|sambusak leave|spring roll sheet|mutabbaq leave|عجينه|رقائق عجين',
        'spring-roll' => 'spring roll|سبرنغ رول', 'shishbarak' => 'shishb\w*|shish b\w*|شيشبرك|ششبرك',
        'dumpling' => 'dumpling|دملنغ|دامبلنغ',
        'shawarma' => 'shaw\w*|شاورما', 'musakhan-roll' => 'musakhan roll|msakhan roll|رول مسخن',
        'nuggets' => 'nugget|popcorn chicken|chicken popcorn|chicken pop|ناغتس|ناجتس|بوب كورن دجاج',
        'burger' => '(?:beef|chicken|meat|turkey) (?:\w+ ){0,3}burger|burger (?:beef|chicken)|برغر|برجر',
        'sausage' => 'sausage|frank\w*|hot ?dog|سجق|نقانق|هوت دوغ',
        'deli-meat' => 'mortadella|mort|luncheon|lucnheon|salami|pepperoni|pastrami|basturma|basterma|مرتديلا|لانشون|سلامي|بسطرمه',
        'smoked-meat' => 'smoked turkey|roast turkey|roast beef|smoked chicken|grilled turkey|ديك رومي مدخن',
        'prepared-chicken' => 'cordon bleu|corden bleu|chicken strip|chicken finger|chicken ring|breaded chicken|crispy chicken|chicken.*(?:patty|pop|zinger|escalope|scallop|tandoori|kabab|kebab|shish)|scallop chicken|chicken schnitzel|دجاج مقرمش|ستربس|بانيه',
        'breaded-food' => 'fillet breaded|breaded fillet',
        'fries' => 'frie|french frie|potato wedge|hash brown|potato frozen|frozen potato|بطاطا مقليه|اصابع بطاطا',
        'onion-rings' => 'onion ring|حلقات بصل',
        'meatball' => 'meatball|kofta|كفته', 'jerky' => 'jerky|قديد',
        'prepared-cheese' => 'cheese stick|mozzarella stick|mozzarilla stix|breaded cheese|crispy.*cheese',
        'ice-cream' => 'ice cream|gelato|sorbet|sobert|ايس كريم|بوظه',
        'pudding' => 'pudding|custard|creme caramel|crème caramel|cream caramel|danette|flan|مهلبيه|كاسترد|دانيت|كريم كراميل',
        'dessert' => 'dessert|حلوى حليب',
        'dessert-mix' => 'topping|wonder whip|whip mix|chantilly',
        'popcorn' => 'popcorn|فشار', 'chips' => 'chip|chips|crisp|شيبس|تشيبس|رقائق بطاطا|رقائق البطاطا',
        'cracker' => 'cracker|crispbread|pretzel|كراكر|مقرمشات',
        'rice-cake' => 'rice cake|كعك ارز|كيك ارز',
        'biscuit' => 'biscuit|cookie|wafer|maamoul|معمول|بسكويت|كوكيز|ويفر',
        'cake' => 'cake|muffin|tart|كيك|كب كيك|مافن|تارت',
        'croissant' => 'croissant|كرواسون', 'pastry' => 'puff|pie|pastr\w*|فطيره|فطائر',
        'candy' => 'mochi|turkish delight|candy|gum|حلقوم|ملبس|علكه|موشي',
        'nut-butter' => '(?:peanut|almond|cashew) butter|زبده فول سوداني|زبده لوز',
        'jam' => 'jam|مربي', 'halawa' => 'halaw\w*|halav\w*|halva|halaweh|حلاوه',
        'chocolate-spread' => 'chocolate spread|hazelnut spread|دهن شوكولاته|كريمه شوكولاته',
        'tomato-paste' => 'tomato paste|tomato puree|معجون طماطم|معجون بندوره|رب بندوره',
        'vegetable-paste' => '(?:garlic|ginger) (?:paste|puree)|معجون (?:garlic|زنجبيل)',
        'sauce' => 'ketchup|mayonnaise|sauce|dressing|كاتشب|مايونيز|صلصه|صوص',
        'flour' => 'flour|دقيق|طحين', 'cereal' => 'cereal|granola|cornflake|حبوب افطار|جرانولا',
        'shrak' => 'shrak|shraak|شراك', 'tortilla' => 'tortilla|تورتيلا', 'toast' => 'toast|توست',
        'bun' => 'bun|roll|brioche|بريوش|خبز برغر', 'rusk' => 'rusk|breadstick|بقسماط|شابوره', 'bread' => 'bread|tannour|baguette|wrap',
        'chocolate-milk' => 'chocolate (?:(?:flavour\w*|flavor\w*) )?milk|milk chocolate drink',
        'plant-milk' => '(?:almond|oat|soy|coconut|rice) milk|milk (?:almond|oat|soy|coconut|rice)',
        'milk-powder' => 'milk powder|powdered milk|حليب بودره|حليب مجفف',
        'chocolate' => 'chocolate|شوكولاته',
        'juice' => 'juice|عصير', 'coffee' => 'coffee|قهوه', 'tea' => 'tea|شاي',
        'soft-drink' => 'cola|soda|soft drink|بيبسي|كولا|مشروب غازي', 'water' => 'water|ماء|مياه',
        'jameed' => 'jameed', 'labneh' => 'labneh', 'yogurt' => 'yogurt|kefir|laban|shane\w*|shanina|zabadi|dairy drink|شنينه',
        'halloumi' => 'halloumi', 'mozzarella' => 'mozzarella|موزاريلا', 'cheddar' => 'cheddar|شيدر',
        'feta' => 'feta|fetta|فيتا', 'cheese' => 'cheese|kashk\w*|kashl\w*|khashk\w*|akkawi|nabulsi|shallal|gouda|brie|edam|ricotta|mascarpone',
        'cream' => 'cream|كريمه|قشطه', 'milk' => 'milk', 'butter' => 'butter', 'ghee' => 'ghee|سمن',
        'olive-oil' => 'olive oil', 'sunflower-oil' => 'sunflower oil|زيت دوار الشمس', 'corn-oil' => 'corn oil|زيت ذره',
        'oil' => 'oil', 'honey' => 'honey|عسل', 'sweetener' => 'sweetener|stevia|sugar substitute|محلي|ستيفيا', 'sugar' => 'sugar|سكر', 'salt' => 'salt|ملح',
        'vinegar' => 'vinegar|خل', 'spice' => 'spice|seasoning|بهار|بهارات', 'zaatar' => 'zaatar|زعتر',
        'sumac' => 'sumac|سماق', 'cumin' => 'cumin|كمون', 'cinnamon' => 'cinnamon|قرفه',
        'tahini' => 'tahini|طحينه',
        'rice' => 'rice|basmati|jasmine', 'maftoul' => 'maftoul|مفتول',
        'mixed-vegetables' => 'mixed vegetable|mix vegetable|mixed vegatable|seven way mix|pea.*carrot|cabbage.*carrot|خضار مشكله',
        'mixed-fruit' => 'tropical mix|fruit mix|فواكه مشكله',
        'olive' => 'olive|زيتون', 'pickle' => 'pickle|pickled|makdous|مخلل|مخللات|مكدوس',
        'lentil' => 'lentil|عدس', 'chickpea' => 'chickpea|حمص حب', 'hummus' => 'humm\w*|hamm\w*|حمص',
        'bean' => 'bean|فاصوليا|فول', 'pea' => 'pea|peas|بازيلا|بازلاء|بزاليا', 'corn' => 'corn|ذره',
        'egg' => 'egg', 'liver' => 'liver|كبد|كبده', 'animal-fat' => 'tail fat|ليه|دهن',
        'lamb' => 'lamb|mutton|ضاني', 'beef' => 'beef', 'veal' => 'veal', 'meat' => 'meat',
        'chicken' => 'chicken|poultry', 'turkey' => 'turkey|ديك رومي', 'quail' => 'quail|سمان',
        'salmon' => 'salmon', 'tuna' => 'tuna|تونا', 'fish' => 'fish|herring|whiting|سمك', 'shrimp' => 'shrimp|prawn',
        'seafood' => 'seafood|crab|squid|ماكولات بحريه',
        'almond' => 'almond', 'cashew' => 'cashew|كاجو', 'walnut' => 'walnut|جوز', 'peanut' => 'peanut',
        'pistachio' => 'pistachio|فستق', 'nuts' => 'nut|مكسرات',
        'fruit-leather' => 'qamar al deen|قمر الدين',
        'date' => 'date|sukari|ratap|تمر', 'raisin' => 'raisin|زبيب', 'apricot' => 'apricot|مشمش',
        'tomato' => 'tomato', 'potato' => 'potato', 'onion' => 'onion', 'garlic' => 'garlic',
        'eggplant' => 'eggplant', 'carrot' => 'carrot', 'cucumber' => 'cucumber', 'molokhia' => 'molokhia|molokhya',
        'spinach' => 'spinach|سبانخ', 'lettuce' => 'lettuce|خس', 'parsley' => 'parsley|بقدونس',
        'coriander' => 'coriander|كزبره', 'mint' => 'mint|نعنع', 'broccoli' => 'broccoli|بروكلي',
        'mushroom' => 'mushroom|فطر', 'pepper' => 'pepper|فلفل', 'zucchini' => 'zucchini|كوسا',
        'lemon' => 'lemon', 'orange' => 'orange', 'apple' => 'apple', 'strawberry' => 'strawberry',
        'banana' => 'banana|موز', 'mango' => 'mango|مانجو', 'avocado' => 'avocado|افوكادو',
        'pear' => 'pear|اجاص|كمثري', 'plum' => 'plum|برقوق', 'peach' => 'peach|خوخ',
        'kiwi' => 'kiwi|kiwifruit|كيوي', 'blueberry' => 'blueberry|blueberrie|توت ازرق',
        'raspberry' => 'raspberry|raspberrie|توت احمر', 'blackberry' => 'blackberry|blackberrie|توت اسود',
        'cherry' => 'cherry|cherrie|كرز', 'melon' => 'melon|شمام', 'watermelon' => 'watermelon|بطيخ',
        'grapefruit' => 'grapefruit|جريب فروت', 'guava' => 'guava|جوافه', 'persimmon' => 'persimmon|kaka|كاكا',
        'pomegranate' => 'pomegranate|رمان', 'pineapple' => 'pineapple|اناناس', 'pomelo' => 'pomelo|بوملي',
        'coconut' => 'coconut|جوز الهند', 'lychee' => 'lychee|ليتشي',
        'beetroot' => 'beetroot|شمندر', 'cauliflower' => 'cauliflower|زهره|قرنبيط', 'ginger' => 'ginger|زنجبيل',
        'cabbage' => 'cabbage|ملفوف', 'radish' => 'radish|فجل', 'turnip' => 'turnip|لفت',
        'fennel' => 'fennel|شمر', 'celery' => 'celery|كرفس', 'leek' => 'leek|كراث', 'pumpkin' => 'pumpkin|يقطين',
        'arugula' => 'arugula|rocket|جرجير', 'basil' => 'basil|ريحان', 'dill' => 'dill|شبت',
        'sage' => 'sage|ميرميه', 'kale' => 'kale|كيل', 'chard' => 'chard|سلق', 'purslane' => 'baqleh|purslane|بقله',
        'thyme' => 'thyme', 'okra' => 'okra|باميا', 'artichoke' => 'artichoke|ارضي شوكي',
        'asparagus' => 'asparagus|asparagu|هليون', 'tamarind' => 'tamarind|تمر هندي',
    ];

    public function type(string $name): ?string
    {
        $name = $this->normalize($name);
        $name = str_replace('full cream milk', 'full fat milk', $name);
        // A topping or filling does not change the identity of the main product.
        $head = preg_split('/\b(?:with|filled with|covered with)\b|\bin (?=olive|sunflower|oil|brine|water|sauce|tomato|syrup|juice)\b|\s+(?:مع|محشو ب|محشوه ب)\s+/u', $name, 2)[0];
        foreach (self::TYPES as $type => $pattern) {
            if (in_array($type, ['cup', 'plate', 'spoon'], true) && preg_match('/\b(?:yogurt|pudding|dessert|ice cream)\b/u', $head)) continue;
            if (preg_match('/(?<![\p{L}\p{N}])(?:'.$pattern.')(?![\p{L}\p{N}])/u', $head)) return $type;
        }
        return preg_match('/\bburger\b/u', $head) ? 'burger' : null;
    }

    public function compatible(string $request, Product $product): bool
    {
        $wanted = $this->type($request);
        if ($wanted === null) return true; // Unknown identities are decided by the AI, not guessed locally.
        $actual = $this->productType($product);
        if ($actual === null) {
            foreach ($product->translations as $translation) {
                $actual = $this->type($translation->name);
                if ($actual !== null) break;
            }
        }
        if ($actual !== $wanted && ! in_array($wanted, self::PARENTS[$actual] ?? [], true)) return false;
        $requestText = $this->normalize($request);
        $productText = $this->normalize($product->name);
        if (in_array($wanted, ['lamb', 'beef', 'veal', 'chicken', 'turkey'], true)) {
            foreach (['lamb', 'beef', 'veal', 'chicken', 'turkey'] as $species) {
                if ($species !== $wanted && preg_match('/\b'.$species.'\b/', $productText)) return false;
            }
        }
        $foodType = ! in_array($wanted, ['moisturizer', 'body-oil', 'shampoo', 'conditioner', 'toothpaste', 'deodorant', 'detergent', 'dishwashing', 'cleaner', 'soap', 'diaper', 'wipe', 'tissue', 'trash-bag', 'glove', 'spoon', 'fork', 'knife', 'cup', 'plate'], true);
        if ($foodType && in_array($product->category?->slug, ['personal-care', 'health-beauty', 'cleaning-laundry'], true)) return false;
        $wholeIngredients = ['almond', 'cashew', 'walnut', 'pistachio', 'rice', 'tomato', 'onion', 'potato', 'garlic', 'carrot', 'eggplant', 'mushroom', 'apple', 'orange', 'strawberry'];
        if (in_array($wanted, $wholeIngredients, true)) {
            foreach (['powder', 'ground', 'dried', 'مجفف', 'مجففه', 'مطحون', 'مطحونه', 'بودره'] as $form) {
                if (preg_match('/\b'.preg_quote($form, '/').'\b/u', $productText) && ! str_contains($requestText, $form)) return false;
            }
        }
        $frozen = str_contains($productText, 'frozen') || in_array($product->category?->slug, ['frozen-food', 'frozen'], true);
        if (preg_match('/\bfresh\b/', $requestText) && $frozen) return false;
        if (preg_match('/\bfrozen\b/', $requestText) && ! $frozen) return false;
        return true;
    }

    public function matches(string $request, Product $product): bool
    {
        if (! $this->compatible($request, $product)) return false;
        $request = $this->normalize($request);
        $name = $this->normalize($product->name.' '.$product->translations->pluck('name')->implode(' '));
        if ($this->type($request) === null) return $request === $name;
        $actual = $this->productType($product);
        $words = explode(' ', $name);
        $identities = array_merge([$actual], self::PARENTS[$actual] ?? []);
        foreach (explode(' ', $request) as $word) {
            if (in_array($word, ['fresh', 'frozen'], true)) continue;
            if ($word === 'small') {
                if (! preg_match('/\b(?:[1-9]\d|1\d{2}|2[0-4]\d|250)\s*(?:ml|مل)\b/iu', $product->name)) return false;
                continue;
            }
            if (in_array($word, $words, true) || in_array($word, $identities, true)) continue;
            if ($this->type($word) !== null && in_array($this->type($word), $identities, true)) continue;
            return false;
        }
        return true;
    }

    public function validateItems(array $items, Collection $products): array
    {
        $catalog = $products->keyBy('id');
        return array_map(function ($item) use ($catalog) {
            $product = $catalog->get($item['product_id']);
            if ($product && (! $this->compatible($item['name'], $product)
                || ($this->type($item['name']) !== null && ! $this->matches($item['name'], $product)))) {
                $item['product_id'] = 0;
                $item['detail'] = '';
            }
            return $item;
        }, $items);
    }

    public function productType(Product $product): ?string
    {
        $type = $this->type($product->name);
        // Counter-cut meats and abbreviated brand titles need category context.
        $subcategory = $product->subcategory_slug;
        if ($subcategory === 'deli-cuts' && in_array($type, [null, 'chicken', 'turkey', 'beef', 'meat'], true)) return 'deli-meat';
        if ($subcategory === 'fries' && in_array($type, [null, 'potato'], true)) return 'fries';
        if ($subcategory === 'pastries' && in_array($type, [null, 'chocolate', 'cheese', 'cream'], true)) return 'pastry';
        if ($subcategory === 'baking-ingredients' && in_array($type, [null, 'pudding', 'cream'], true)) return 'dessert-mix';
        if ($type === null) {
            if (in_array($subcategory, ['seafood', 'fish-seafood'], true) && preg_match('/\bfillet\b/i', $product->name)) return 'fish';
            if ($subcategory === 'biscuits-wafers') return 'biscuit';
            if ($subcategory === 'ready-meals' && preg_match('/\bburger\b/i', $product->name)) return 'burger';
        }
        return $type;
    }

    private function normalize(string $text): string
    {
        return app(CatalogCandidateSelector::class)->normalize($text);
    }
}
