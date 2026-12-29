<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\CatalogTranslationService;
use Illuminate\Http\Request;

class TranslationController
{
    public function __invoke(Request $request, CatalogTranslationService $service)
    {
        $category = $request->input('type') === 'category';
        return response()->json($service->draft($request->validate([
            'type' => ['required', 'in:category,product'],
            'target' => ['required', 'in:en,ar'],
            'name' => ['required', 'string', $category ? 'max:80' : 'max:180'],
            'detail' => ['nullable', 'string', $category ? 'max:500' : 'max:5000'],
        ])));
    }
}
