<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;

class BackfillCatalogTranslations extends Command
{
    protected $signature = 'smartcommerce:backfill-catalog {--dry-run : Report without writing}';

    protected $description = 'Copy reliably identified legacy catalog text into translation rows without overwriting reviews';

    public function handle(): int
    {
        $created = 0;
        $uncertain = [];
        foreach ([Category::class => 'description', Product::class => 'detail'] as $model => $descriptionField) {
            $model::query()->orderBy('id')->chunkById(100, function ($records) use ($descriptionField, &$created, &$uncertain) {
                foreach ($records as $record) {
                    $name = trim((string) $record->name);
                    $hasArabic = preg_match('/\p{Arabic}/u', $name) === 1;
                    $hasLatin = preg_match('/[A-Za-z]/u', $name) === 1;
                    if ($name === '' || $hasArabic === $hasLatin) {
                        $uncertain[] = class_basename($record).':'.$record->id;
                        continue;
                    }

                    $locale = $hasArabic ? 'ar' : 'en';
                    if ($record->translations()->where('locale', $locale)->exists()) {
                        continue;
                    }
                    if (! $this->option('dry-run')) {
                        $record->translations()->firstOrCreate(['locale' => $locale], [
                            'name' => $name,
                            $descriptionField => $record->{$descriptionField},
                        ]);
                    }
                    $created++;
                }
            });
        }

        $this->info(($this->option('dry-run') ? 'Would create ' : 'Created ').$created.' translation rows.');
        $this->line('Uncertain names for review: '.(count($uncertain) ? implode(', ', $uncertain) : 'none'));
        return self::SUCCESS;
    }
}
