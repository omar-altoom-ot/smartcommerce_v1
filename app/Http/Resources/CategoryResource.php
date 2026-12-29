<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->localizedValue('name', app()->getLocale()),
            'description' => $this->localizedValue('description', app()->getLocale()),
            'locale' => app()->getLocale(),
            'image_url' => $this->imageUrl(),
            'subcategories' => json_decode($this->subcategories ?? '[]', true),
            'active_products_count' => $this->whenCounted('activeProducts'),
        ];
    }
}
