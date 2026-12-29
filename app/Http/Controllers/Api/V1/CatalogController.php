<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function bootstrap(Request $request)
    {
        $store = StoreSetting::values();
        if ($request->user()) {
            unset($store['email']);
        }

        return response()->json([
            'store' => $store,
            'user' => $request->user()?->only(['id', 'name', 'email', 'role']),
            'locale' => app()->getLocale(),
        ]);
    }

    public function home()
    {
        $categories = Category::query()->with('translations')
            ->withCount(['activeProducts'])
            ->whereHas('activeProducts')->orderBy('name')->get();
        $products = Product::query()->active()->inStock()
            ->with(['translations', 'category.translations'])->latest('id');
        $featured = (clone $products)->where('is_featured', true)->limit(8)->get();
        if ($featured->isEmpty()) {
            $featured = (clone $products)->limit(8)->get();
        }

        return response()->json([
            'categories' => CategoryResource::collection($categories),
            'featured' => ProductResource::collection($featured),
            'new_arrivals' => ProductResource::collection((clone $products)->limit(4)->get()),
        ]);
    }

    public function categories()
    {
        return CategoryResource::collection(Category::query()->with('translations')
            ->withCount('activeProducts')->orderBy('name')->get());
    }

    public function products(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'subcategory' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,name,popular'],
        ]);

        $products = Product::query()->active()->with(['translations', 'category.translations']);
        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $products->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)->orWhere('detail', 'like', $term)
                    ->orWhereIn('name', \App\Support\CatalogText::searchTerms(trim($term, '%')))
                    ->orWhereHas('translations', fn ($q) => $q->where('name', 'like', $term)->orWhere('detail', 'like', $term))
                    ->orWhereHas('category.translations', fn ($q) => $q->where('name', 'like', $term));
            });
        }
        if (isset($filters['category'])) $products->where('category_id', $filters['category']);
        if (isset($filters['subcategory'])) $products->where('subcategory_slug', $filters['subcategory']);
        if (isset($filters['min_price'])) $products->where('price', '>=', $filters['min_price']);
        if (isset($filters['max_price'])) $products->where('price', '<=', $filters['max_price']);
        if ($request->boolean('in_stock')) $products->inStock();

        match ($filters['sort'] ?? 'latest') {
            'price_asc' => $products->orderBy('price')->orderBy('id'),
            'price_desc' => $products->orderByDesc('price')->orderBy('id'),
            'name' => $products->orderBy('name')->orderBy('id'),
            'popular' => $products->withCount('orderItems')->orderByDesc('order_items_count')->orderByDesc('id'),
            default => $products->orderByDesc('id'),
        };

        return ProductResource::collection($products->paginate(12)->withQueryString());
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        return new ProductResource($product->load(['translations', 'category.translations']));
    }
}
