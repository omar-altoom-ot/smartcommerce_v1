@extends('layouts.admin')

@section('title', 'Activity')

@section('content')
    <div class="admin-activity">
        <header class="admin-activity-heading">
            <h1>Activity</h1>
        </header>

        <section class="admin-activity-queue" aria-labelledby="activity-orders-title">
            <header class="admin-activity-queue-head">
                <h2 id="activity-orders-title">New orders</h2>
                <p>Awaiting confirmation</p>
                <a class="text-link" href="{{ route('admin.orders', ['status' => 'new']) }}">View orders</a>
            </header>
            <div class="admin-activity-items">
                @forelse($newOrders as $order)
                    <a class="activity-row" href="{{ route('admin.orders.show', $order) }}">
                        <div>
                            <strong dir="auto">{{ $order->order_number }}</strong>
                            <span dir="auto">{{ $order->user?->name ?? $order->first_name.' '.$order->last_name }} · {{ number_format((float) $order->total, 2) }} {{ $order->currency }}</span>
                        </div>
                        <time>{{ $order->created_at->diffForHumans() }}</time>
                    </a>
                @empty
                    <p class="admin-activity-empty">No unconfirmed orders.</p>
                @endforelse
            </div>
        </section>

        <section class="admin-activity-queue" aria-labelledby="activity-reviews-title">
            <header class="admin-activity-queue-head">
                <h2 id="activity-reviews-title">Reviews</h2>
                <p>Awaiting moderation</p>
                <a class="text-link" href="{{ route('admin.reviews', ['status' => 'pending']) }}">View reviews</a>
            </header>
            <div class="admin-activity-items">
                @forelse($pendingReviews as $review)
                    <a class="activity-row" href="{{ route('admin.reviews', ['status' => 'pending']) }}">
                        <div>
                            <strong dir="auto">{{ $review->product?->name ?? 'Deleted product' }}</strong>
                            <span dir="auto">{{ $review->user?->name ?? 'Unknown customer' }} · {{ $review->rating }}/5</span>
                        </div>
                        <time>{{ $review->created_at->diffForHumans() }}</time>
                    </a>
                @empty
                    <p class="admin-activity-empty">No reviews to moderate.</p>
                @endforelse
            </div>
        </section>

        <section class="admin-activity-queue" aria-labelledby="activity-messages-title">
            <header class="admin-activity-queue-head">
                <h2 id="activity-messages-title">Unread messages</h2>
                <p>Storefront contact form</p>
                <a class="text-link" href="{{ route('admin.messages', ['status' => 'unread']) }}">Open inbox</a>
            </header>
            <div class="admin-activity-items">
                @forelse($unreadMessages as $message)
                    <a class="activity-row" href="{{ route('admin.messages', ['status' => 'unread']) }}">
                        <div>
                            <strong dir="auto">{{ $message->subject ?: 'No subject' }}</strong>
                            <span dir="auto">{{ $message->name }} · {{ \Illuminate\Support\Str::limit($message->message, 60) }}</span>
                        </div>
                        <time>{{ $message->created_at->diffForHumans() }}</time>
                    </a>
                @empty
                    <p class="admin-activity-empty">No unread messages.</p>
                @endforelse
            </div>
        </section>

        <section class="admin-activity-queue" aria-labelledby="activity-stock-title">
            <header class="admin-activity-queue-head">
                <h2 id="activity-stock-title">Low stock</h2>
                <p>Five units or fewer</p>
                <a class="text-link" href="{{ route('admin.products', ['status' => 'low']) }}">Manage stock</a>
            </header>
            <div class="admin-activity-items">
                @forelse($lowStock as $product)
                    <a class="activity-row" href="{{ route('admin.products.edit', $product) }}">
                        <div>
                            <strong dir="auto">{{ $product->name }}</strong>
                            <span dir="auto">{{ $product->category?->name ?? 'Uncategorised' }} · {{ number_format((float) $product->price, 2) }} {{ $store['currency'] }}</span>
                        </div>
                        <span class="stock-count {{ $product->stock < 1 ? 'is-out' : 'is-low' }}">{{ $product->stock < 1 ? 'Out of stock' : $product->stock . ' left' }}</span>
                    </a>
                @empty
                    <p class="admin-activity-empty">No products are low on stock.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
