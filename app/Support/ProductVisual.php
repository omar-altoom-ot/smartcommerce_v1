<?php

namespace App\Support;

class ProductVisual
{
    public static function icon(string $name): string
    {
        $normalize = fn ($text) => strtr(mb_strtolower($text), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        $name = $normalize($name);
        $matches = [
            'cup-straw' => ['عصير', 'juice', 'مشروب', 'drink'],
            'yogurt' => ['دانيت', 'danette', 'لبن', 'لبنه', 'yogurt', 'yoghurt', 'labneh'],
            'chocolate' => ['شوكول', 'chocolate'],
            'fries' => ['بطاطا مجمده', 'fries', 'frozen potatoes'],
            'chips' => ['شيبس', 'شبس', 'رقائق بطاط', 'chips', 'crisps'],
            'courgette' => ['كوسا', 'courgette', 'zucchini'],
            'cucumber' => ['خيار', 'cucumber'],
            'tomato' => ['بندوره', 'طماطم', 'tomato', 'tomatoes'],
            'potato' => ['بطاط', 'potato', 'potatoes'],
            'pepper' => ['فلفل', 'pepper'],
            'lemon' => ['ليمون', 'lemon'],
            'apple' => ['تفاح', 'apple'],
            'oil-bottle' => ['زيت', 'oil'],
            'jameed' => ['جميد', 'jameed'],
            'milk' => ['حليب', 'milk'],
            'cheese' => ['جبنه', 'جبن', 'cheese'],
            'butter' => ['زبده', 'butter'],
            'jar' => ['سمنه', 'طحينه', 'ghee', 'tahini'],
            'pine-nuts' => ['صنوبر', 'pine nut'],
            'almond' => ['لوز', 'almond'],
            'nuts' => ['مكسرات', 'nuts', 'cashew', 'فستق'],
            'dates' => ['تمر', 'dates', 'medjool'],
            'chicken' => ['دجاج', 'chicken', 'poultry'],
            'beef' => ['لحم', 'كفته', 'beef', 'lamb', 'meat', 'kofta'],
            'fish' => ['سمك', 'fish', 'salmon', 'tuna'],
            'burger-bun' => ['برغر', 'برجر', 'burger', 'bun'],
            'flatbread' => ['خبز عربي', 'شراك', 'صاج', 'flatbread', 'shrak', 'saj'],
            'bread' => ['خبز', 'توست', 'bread', 'toast'],
            'cookie' => ['بسكويت', 'كعك', 'biscuit', 'cookie', 'kaak'],
            'rice' => ['ارز', 'رز ', 'rice'],
            'lentils' => ['عدس', 'lentil'],
            'chickpeas' => ['حمص', 'chickpea'],
            'beans' => ['فاصوليا', 'bean'],
            'pasta' => ['معكرونه', 'مكرونه', 'pasta', 'penne'],
            'peas' => ['بازيلاء', 'بازيلا', 'peas'],
            'corn' => ['ذره', 'corn'],
            'leaf' => ['سبانخ', 'ملوخيه', 'spinach', 'molokhia', 'lettuce'],
            'coffee' => ['قهوه', 'coffee'],
            'tea' => ['شاي', 'tea'],
            'water' => ['مياه', 'ماء', 'water'],
            'vegetables' => ['خضار', 'vegetables'],
        ];
        foreach ($matches as $icon => $keywords) {
            foreach ($keywords as $keyword) {
                $keyword = $normalize($keyword);
                $matchesName = preg_match('/[a-z]/', $keyword)
                    ? preg_match('/(?<![a-z])'.preg_quote($keyword, '/').'s?(?![a-z])/u', $name)
                    : preg_match('/(?<!\p{L})'.preg_quote($keyword, '/').($keyword === 'لبن' ? '(?!\p{L})' : '').'/u', $name);
                if ($matchesName) return $icon;
            }
        }

        return 'package';
    }

    public static function imageUrl(string $name): string
    {
        return asset('images/catalog-icons/'.self::icon($name).'.svg');
    }
}
