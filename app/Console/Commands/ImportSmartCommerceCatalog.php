<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportSmartCommerceCatalog extends Command
{
    protected $signature = 'catalog:import-smartcommerce {--dry-run : Validate without changing data} {--images-only : Update category photos only}';

    protected $description = 'Import the supplied SmartCommerce catalog with product type corrections and stock of 100';

    public function handle(): int
    {
        $data = json_decode(file_get_contents(database_path('data/SmartCommerce.json')), true, flags: JSON_THROW_ON_ERROR);
        $images = json_decode(file_get_contents(database_path('data/category-images.json')), true, flags: JSON_THROW_ON_ERROR);
        if ($this->option('images-only')) {
            if (! $this->option('dry-run')) {
                DB::transaction(function () use ($images) {
                    foreach ($images as $slug => $url) {
                        DB::table('categories')->where('slug', $slug)->update(['image_url' => $url, 'updated_at' => now()]);
                    }
                });
            }
            $this->info(count($images).' category photos '.($this->option('dry-run') ? 'validated.' : 'updated.'));
            return self::SUCCESS;
        }
        Validator::make($data, [
            'categories' => 'required|array|min:1',
            'categories.*.name' => 'required|string|max:80',
            'categories.*.slug' => 'required|string|max:100|distinct',
            'products' => 'required|array|min:1',
            'products.*.name' => 'required|string|max:180',
            'products.*.slug' => 'required|string|max:200|distinct',
            'products.*.category_slug' => 'required|string',
            'products.*.subcategory_slug' => 'required|string|max:100',
            'products.*.subcategory_name' => 'required|string',
            'products.*.price' => 'required|numeric|min:0',
            'products.*.image_url' => 'nullable|url|max:2048',
            'products.*.detail' => 'nullable|string',
        ])->validate();

        $categories = array_column($data['categories'], null, 'slug');
        $subcategories = [];
        $corrected = 0;
        foreach ($data['products'] as &$product) {
            $original = [$product['category_slug'], $product['subcategory_slug']];
            // Keep all cheese/labneh together, including counter-cut dairy products.
            if ($product['category_slug'] === 'deli' && $product['subcategory_slug'] === 'cheese-labneh') {
                $product['category_slug'] = 'dairy';
                $labneh = preg_match('/labneh|labaneh|labane/i', $product['name']) === 1;
                $product['subcategory_slug'] = $labneh ? 'yoghurts-labneh' : 'cheese';
                $product['subcategory_name'] = $labneh ? 'Yoghurts & Labneh' : 'Cheese';
            }
            if ($product['name'] === 'Nabil Green Beans Cut, 400g') {
                $product['category_slug'] = 'frozen-food';
                $product['subcategory_slug'] = 'fruit-and-veg';
                $product['subcategory_name'] = 'Fruit And Veg';
            }
            if (! isset($categories[$product['category_slug']])) {
                throw new \RuntimeException('Unknown category for '.$product['name']);
            }
            $corrected += $original !== [$product['category_slug'], $product['subcategory_slug']] ? 1 : 0;
            $subcategories[$product['category_slug']][$product['subcategory_slug']] = [
                'slug' => $product['subcategory_slug'], 'name' => $product['subcategory_name'],
            ];
        }
        unset($product);
        $this->info(count($data['products']).' products; '.count($categories).' categories; '.$corrected.' type corrections. Stock: 100 each.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($data, $categories, $subcategories, $images) {
            $ids = [];
            $now = now();
            foreach ($categories as $slug => $category) {
                DB::table('categories')->updateOrInsert(['slug' => $slug], [
                    'name' => $category['name'],
                    'image_url' => $images[$slug] ?? null,
                    'subcategories' => json_encode(array_values($subcategories[$slug] ?? []), JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $ids[$slug] = DB::table('categories')->where('slug', $slug)->value('id');
            }
            $rows = [];
            foreach ($data['products'] as $product) {
                $rows[] = [
                    'category_id' => $ids[$product['category_slug']],
                    'subcategory_slug' => $product['subcategory_slug'],
                    'name' => $product['name'], 'slug' => $product['slug'],
                    'detail' => $product['detail'], 'image_url' => $product['image_url'],
                    'price' => round((float) $product['price'], 2), 'stock' => 100,
                    'is_active' => true, 'is_featured' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('products')->upsert($chunk, ['slug'], [
                    'category_id', 'subcategory_slug', 'name', 'detail', 'image_url',
                    'price', 'stock', 'is_active', 'updated_at',
                ]);
            }
        });
        $this->info('SmartCommerce catalog imported successfully.');
        return self::SUCCESS;
    }
}
