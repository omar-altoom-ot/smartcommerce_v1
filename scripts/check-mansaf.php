<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$products = App\Models\Product::active()->inStock()->with(['translations', 'category.translations'])->get()->keyBy('id');
$result = app(App\Services\OpenRouterService::class)->makeList('بدي مكونات منسف لـ٤ أشخاص', $products, null);
$result['catalog_count'] = $products->count();
$result['items'] = array_map(function ($item) use ($products) {
    return $item + ['matched_product' => $products->get($item['product_id'])?->name];
}, $result['items']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
