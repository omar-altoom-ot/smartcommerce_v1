<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', 'in:new,preparing,out_for_delivery,delivered,cancelled']]);
        $orders = $request->user()->orders()->withCount('items')->latest();
        if ($request->expectsJson()) {
            $orders->select(['id', 'order_number', 'status', 'payment_status', 'payment_method', 'total', 'currency', 'created_at'])->withCount('items');
        }
        if ($request->filled('status')) {
            $orders->where('status', $request->status);
        }

        $data = [
            'orders' => $orders->paginate(10)->withQueryString(),
            'statusCounts' => $request->user()->orders()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ];
        return $request->expectsJson() ? response()->json($data) : view('user.orders', $data);
    }

    public function show(Request $request, $id)
    {
        $order = $request->user()->orders()->with('items')->findOrFail($id);
        app(\App\Services\StripeService::class)->syncPayment($order);
        if ($request->is('api/v1/orders/*')) {
            return response()->json($order->only(['id', 'order_number', 'status', 'payment_status', 'payment_method',
                'subtotal', 'delivery_fee', 'tax_amount', 'total', 'currency', 'created_at', 'items']));
        }
        if ($request->expectsJson()) {
            return response()->json(['status' => $order->status, 'payment_status' => $order->payment_status]);
        }

        return view('user.order-details', compact('order'));
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $orders->cancel($order, true);

        if ($request->expectsJson()) {
            return response()->noContent();
        }
        return back()->with('success', 'Your order has been cancelled and the items were returned to stock.');
    }
}
