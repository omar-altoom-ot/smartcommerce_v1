<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\ProductTypeMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTypeMatcherTest extends TestCase
{
    public static function identityCases(): array
    {
        return [
            ['رز', 'Reef Brown Rice Bread, 7 Pieces', false],
            ['rice', 'Rice flour 500g', false],
            ['rice', 'Rice milk 1L', false],
            ['rice', 'Brown rice chips 60g', false],
            ['rice', 'Rice pudding 100g', false],
            ['rice', 'Rice cereal 250g', false],
            ['rice', 'Vine Leaves Stuffed with Rice 400g', false],
            ['rice', 'Basmati 500g', true],
            ['رز', 'Egyptian rice 1kg', true],
            ['خبز رز', 'Reef Brown Rice Bread, 7 Pieces', true],
            ['دقيق ارز', 'Rice flour 500g', true],
            ['حليب', 'Milk chocolate 100g', false],
            ['حليب', 'Almond milk 1L', false],
            ['milk', 'Milk powder 400g', false],
            ['milk', 'Milk toast bread 600g', false],
            ['milk', 'Milk chocolate cookies 200g', false],
            ['حليب', 'Full fat fresh milk 1L', true],
            ['حليب', 'Full cream milk 1L', true],
            ['شوكولاتة', 'Milk chocolate 100g', true],
            ['شوكولاتة', 'Chocolate milk 250ml', false],
            ['شوكولاتة', 'Chocolate biscuits 200g', false],
            ['شوكولاتة', 'Chocolate spread 350g', false],
            ['حليب بالشوكولاتة', 'Chocolate milk 250ml', true],
            ['لوز', 'Almond milk 1L', false],
            ['لوز', 'Coconut and almond bread 300g', false],
            ['لوز', 'Almond flour 500g', false],
            ['لوز', 'Almond butter 200g', false],
            ['لوز', 'Almond chocolate 100g', false],
            ['لوز', 'Whole almonds 100g', true],
            ['دجاج', 'Chicken stock cubes 100g', false],
            ['chicken', 'Chicken nuggets 900g', false],
            ['chicken', 'Chicken flavored noodles 80g', false],
            ['chicken', 'Chicken luncheon 340g', false],
            ['chicken', 'Chicken dumplings 500g', false],
            ['chicken', 'Wadi Fillet Breaded Mild 900g', false],
            ['burger', 'Freshly Foods Steak House Burger 454g', true],
            ['burger', 'Burger cheese slices 200g', false],
            ['burger', 'Burger buns 480g', false],
            ['chicken', 'Chicken breast 1kg', true],
            ['لحم غنم', 'Mixed beef and lamb meat 500g', false],
            ['لحم غنم', 'Lamb liver 500g', false],
            ['لحم غنم', 'Lamb kofta 500g', false],
            ['لحم غنم', 'Boneless lamb meat 1kg', true],
            ['بندورة', 'Tomato paste 135g', false],
            ['tomato', 'Tomato sauce 350g', false],
            ['بندورة', 'Fresh tomatoes 1kg', true],
            ['ثوم', 'Garlic powder 50g', false],
            ['ثوم', 'Garlic paste 200g', false],
            ['ثوم', 'Fresh garlic 250g', true],
            ['زبدة', 'Butter cookies 200g', false],
            ['زبدة', 'Peanut butter 200g', false],
            ['سمنة', 'Unsalted butter 100g', false],
            ['سمنة', 'Pure ghee 500g', true],
            ['جبنة', 'Cheese sandwich 80g', false],
            ['جبنة', 'Breaded cheese sticks 500g', false],
            ['جبنة', 'Cream cheese 200g', true],
            ['جبنة', 'Halloumi 200g', true],
            ['شيبس', 'Frozen French fries 1kg', false],
            ['شيبس', 'Salted potato chips 100g', true],
            ['بطاطا', 'Potato chips 100g', false],
            ['بطاطا', 'Potato wedges 750g', false],
            ['بطاطا', 'Fresh potatoes 1kg', true],
            ['onion', 'Crispy onion rings 500g', false],
            ['زيت زيتون', 'Olive oil body lotion 250ml', false],
            ['زيت زيتون', 'Olive oil soap 100g', false],
            ['زيت زيتون', 'Pure olive oil 500ml', true],
            ['عصير', 'Orange juice flavored candy 50g', false],
            ['عصير', 'Fresh orange juice 1L', true],
            ['شاي', 'Tea biscuits 200g', false],
            ['شاي', 'Black tea bags 100g', true],
            ['سكر', 'Stevia sugar substitute 100g', false],
            ['صابون', 'Milk soap bar 100g', true],
            ['cucumber', 'Cucumber moisturizing gel 200ml', false],
            ['زيت زيتون', 'Tuna in olive oil 160g', false],
            ['تونا', 'Tuna in olive oil 160g', true],
            ['دجاج طازج', 'Frozen chicken breast 1kg', false],
            ['دجاج مجمد', 'Fresh chicken breast 1kg', false],
        ];
    }

    #[DataProvider('identityCases')]
    public function test_primary_identity_instead_of_ingredient_mentions(string $request, string $name, bool $expected): void
    {
        $product = new Product(['name' => $name]);
        $product->setRelation('translations', collect());
        $product->setRelation('category', null);
        $matcher = app(ProductTypeMatcher::class);
        $this->assertSame($expected, $matcher->compatible($request, $product), $request.' => '.$name);
    }
}
