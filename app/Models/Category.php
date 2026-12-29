<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function translations()
    {
        return $this->hasMany(CategoryTranslation::class);
    }

    public function localizedValue(string $field, string $locale): ?string
    {
        $this->loadMissing('translations');
        $translations = $this->translations;

        foreach ([$locale, 'en'] as $preferred) {
            $value = $translations->firstWhere('locale', $preferred)?->{$field};
            if (filled($value)) {
                return \App\Support\CatalogText::translate($value, $locale, $field === 'name' ? 'Category #'.$this->id : '');
            }
        }

        $value = $this->{$field} ?: $translations->first(fn ($translation) => filled($translation->{$field}))?->{$field};
        return \App\Support\CatalogText::translate($value, $locale, $field === 'name' ? 'Category #'.$this->id : '');
    }

    public function activeProducts()
    {
        return $this->hasMany(Product::class)->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function imageUrl(): string
    {
        if (filled($this->image_url)) {
            return $this->image_url;
        }

        $path = 'images/demo/'.$this->slug.'.svg';

        return File::exists(public_path($path))
            ? asset($path)
            : asset('images/demo/basket.svg');
    }

    public function iconName(): string
    {
        return match ($this->slug) {
            'dairy' => 'milk',
            'meat' => 'beef',
            'fresh' => 'carrot',
            'drinks' => 'cup-straw',
            'bakery' => 'bread',
            'frozen' => 'snowflake',
            'snacks' => 'cookie',
            'pantry' => 'wheat',
            default => 'package',
        };
    }

    public static function generateSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
