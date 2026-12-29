<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$products = App\Models\Product::active()->inStock()->with(['translations', 'category.translations'])->get();
$matcher = app(App\Services\ProductTypeMatcher::class);
$report = ['catalog_count' => $products->count(), 'requests' => []];
foreach (['رز', 'حليب', 'لوز', 'دجاج', 'بندورة', 'زيت زيتون', 'شوكولاتة', 'ثوم', 'جبنة', 'شامبو'] as $request) {
    $matches = $products->filter(fn ($product) => $matcher->matches($request, $product));
    $report['requests'][$request] = ['count' => $matches->count(), 'examples' => $matches->take(in_array('--all', $argv, true) ? 1000 : 3)->pluck('name')->values()->all()];
}
$unknown = $products->filter(fn ($product) => $matcher->productType($product) === null);
$report['unrecognized_title_count'] = $unknown->count();
$report['unrecognized_examples'] = $unknown->pluck('name')->values()->all();
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
