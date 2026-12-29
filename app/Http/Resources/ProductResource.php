<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'subcategory_slug' => $this->subcategory_slug,
            'name' => $this->localizedValue('name', app()->getLocale()),
            'detail' => $this->localizedValue('detail', app()->getLocale()),
            'locale' => app()->getLocale(),
            'price' => $this->price,
            'stock' => $this->stock,
            'is_featured' => $this->is_featured,
            'image_url' => $this->imageUrl(),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
