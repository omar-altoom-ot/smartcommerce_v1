<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCtownCatalog extends Command
{
    protected $signature = 'catalog:import-ctown {--file= : Path to the supplied catalog JSON} {--replace : Replace the existing catalog} {--classify-only : Update category assignments without replacing products or stock} {--dry-run : Validate without modifying data}';

    protected $description = 'Import the supplied CTown catalog, keeping historical order snapshots';

    public function handle(): int
    {
        $data = json_decode(file_get_contents($this->option('file') ?: database_path('data/ctown-catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $classification = json_decode(file_get_contents(database_path('data/ctown-classification.json')), true, flags: JSON_THROW_ON_ERROR);
        $categories = [];
        foreach ($data['categories'] as $category) {
            if (isset($categories[$category['slug']])) {
                throw new \RuntimeException('Duplicate category slug.');
            }
            $categories[$category['slug']] = $category;
        }
        $products = [];
        $slugs = [];
        foreach ($data['products'] as $product) {
            $assignment = $classification[$product['id']] ?? null;
            if (! $assignment || $assignment['title'] !== $product['title']) {
                throw new \RuntimeException('Missing reviewed classification: '.$product['id']);
            }
            $category = $assignment['categorySlug'];
            if (! isset($categories[$category]) || ! is_numeric($product['price']) || $product['price'] < 0 || blank($product['title'])) {
                throw new \RuntimeException('Invalid product: '.$product['id']);
            }
            if (! in_array($assignment['subcategorySlug'], array_column($categories[$category]['subCategories'], 'slug'), true)) {
                throw new \RuntimeException('Invalid reviewed subcategory: '.$product['id']);
            }
            $slug = Str::limit($product['slug'] ?: Str::slug($product['title']), 150, '');
            if (isset($slugs[$slug])) {
                $slug .= '-'.$product['id'];
            }
            if (isset($slugs[$slug]) || isset($products[$product['id']])) {
                throw new \RuntimeException('Duplicate product identity.');
            }
            $slugs[$slug] = true;
            $products[$product['id']] = [...$product, 'slug' => $slug, 'categorySlug' => $category, 'subcategorySlug' => $assignment['subcategorySlug']];
        }
        $this->info(count($categories).' categories; '.count($products).' products validated.');
        if (! $data['complete']) {
            $this->warn('The supplied export is incomplete; only supplied products will be imported.');
        }
        $this->line($this->option('classify-only') ? 'Existing stock quantities will be preserved.' : 'Stock quantity is set to 100 for each product.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        if ($this->option('classify-only')) {
            DB::transaction(function () use ($products) {
                $ids = DB::table('categories')->pluck('id', 'slug');
                foreach ($products as $product) {
                    if (! isset($ids[$product['categorySlug']]) || ! DB::table('products')->where('slug', $product['slug'])->exists()) {
                        throw new \RuntimeException('Catalog does not match the supplied export.');
                    }
                    DB::table('products')->where('slug', $product['slug'])->update([
                        'category_id' => $ids[$product['categorySlug']],
                        'subcategory_slug' => $product['subcategorySlug'],
                        'updated_at' => now(),
                    ]);
                }
            });
            $this->info('Category and subcategory assignments updated for '.count($products).' products.');
            return self::SUCCESS;
        }
        if (! $this->option('replace')) {
            $this->error('Use --replace after creating a database backup.');
            return self::FAILURE;
        }
        DB::transaction(function () use ($categories, $products) {
            // Foreign keys retain order item names/prices and clear obsolete catalog links.
            DB::table('products')->delete();
            DB::table('categories')->delete();
            $ids = [];
            $now = now();
            foreach ($categories as $slug => $category) {
                $ids[$slug] = DB::table('categories')->insertGetId([
                    'name' => trim($category['name']), 'slug' => $slug,
                    'image_url' => $category['imageUrl'] ?: null,
                    'subcategories' => json_encode($category['subCategories'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $rows = [];
            foreach ($products as $product) {
                $rows[] = [
                    'category_id' => $ids[$product['categorySlug']],
                    'subcategory_slug' => $product['subcategorySlug'],
                    'name' => $product['title'], 'slug' => $product['slug'],
                    'detail' => $product['description'], 'image_url' => $product['image'],
                    'price' => round((float) $product['price'], 2),
                    'stock' => 100,
                    'is_active' => true, 'is_featured' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('products')->insert($chunk);
            }
        });
        $this->info('Catalog replaced successfully.');
        return self::SUCCESS;
    }
}
