<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $items = $request->user()->wishlistItems()->whereHas('product', fn ($query) => $query->active())
                ->with(['product.translations', 'product.category.translations'])->latest()->get();
            return response()->json(['items' => $items->map(fn ($item) => [
                'id' => $item->id, 'product' => new \App\Http\Resources\ProductResource($item->product),
            ])]);
        }
        return view('user.wishlist', [
            'items' => $request->user()->wishlistItems()->with('product.category')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        Product::where('is_active', true)->findOrFail($data['product_id']);
        $item = $request->user()->wishlistItems()->firstOrCreate($data);

        if ($request->expectsJson()) {
            return response()->noContent();
        }
        return back()->with('success', $item->wasRecentlyCreated ? 'Saved to your wishlist.' : 'This product is already in your wishlist.');
    }

    public function destroy(Request $request, $id)
    {
        $request->user()->wishlistItems()->findOrFail($id)->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }
        return back()->with('success', 'Removed from your wishlist.');
    }
}
