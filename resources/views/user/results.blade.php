@extends('layouts.user')

@section('title', 'Your smart list')
@section('meta_description', 'Review the catalogue matches for your smart shopping list.')

@section('content')
    <div class="container">
        @include('components.breadcrumbs', ['items' => [
            ['label' => 'Smart lists', 'url' => route('history')],
            ['label' => 'Results'],
        ]])

        <header class="page-head page-head-split">
            <div>
                <span class="eyebrow">{{ $list->source === 'ai' ? 'Smart list' : 'Catalogue match' }}</span>
                <h1>Your list is ready</h1>
                <p>“{{ $list->prompt }}”</p>
            </div>
            <div class="page-head-aside page-head-count">
                <strong>{{ $results->flatten()->count() }}</strong>
                <span>available {{ \Illuminate\Support\Str::plural('match', $results->flatten()->count()) }}</span>
            </div>
        </header>

        @if($unavailable->isNotEmpty())
            <div class="alert alert-info" role="status">
                <span class="alert-icon">@include('components.icon', ['name' => 'info', 'size' => 18])</span>
                <div>
                    <strong>{{ app()->getLocale() === 'ar' ? 'أصناف غير متوفرة حاليًا' : 'Currently unavailable items' }}</strong>
                    <div dir="auto">{{ $unavailable->map(fn ($name) => $ingredientNames[$name] ?? $name)->join(app()->getLocale() === 'ar' ? '، ' : ', ') }}</div>
                </div>
            </div>
        @endif

        @if($list->source !== 'ai')
            <div class="alert alert-info" role="status">
                <span class="alert-icon">@include('components.icon', ['name' => 'info', 'size' => 18])</span>
                <div>No AI provider is connected, so this is a local catalogue match. Only real, in-stock products are shown; nothing is invented.</div>
            </div>
        @endif

        @if($results->isEmpty())
            @include('components.empty-state', [
                'icon' => 'spark',
                'title' => 'No matching products right now',
                'text' => 'The catalogue may have changed since this list was made. Try a new list or browse the aisles.',
                'actionUrl' => route('ai.page'),
                'actionLabel' => 'Build a new list',
                'secondaryUrl' => route('browse'),
                'secondaryLabel' => 'Browse products',
            ])
        @else
            <div class="results-layout">
                <form method="post" action="{{ route('smart-list.choose', $list) }}" class="results-form">
                    @csrf
                    <div class="result-groups">
                        @foreach($results as $name => $items)
                            <section class="result-group panel">
                                <header class="result-group-head">
                                    <div>
                                        <h2 dir="auto">{{ $ingredientNames[$name] ?? $name }}</h2>
                                        <p>{{ $items->count() }} {{ \Illuminate\Support\Str::plural('option', $items->count()) }} from the catalogue</p>
                                    </div>
                                    <span class="result-group-badge">@include('components.icon', ['name' => 'check', 'size' => 14]) Matched</span>
                                </header>

                                @if($items->count() > 1)
                                    <label class="result-alternative">
                                        <span class="field-label">Choose an alternative</span>
                                        <select class="input" data-alternative>
                                            @foreach($items as $option)<option value="{{ $option->id }}">{{ $option->product->localizedValue('name', app()->getLocale()) }}</option>@endforeach
                                        </select>
                                    </label>
                                @endif
                                <ul class="result-items">
                                    @foreach($items as $item)
                                        @php($product = $item->product)
                                        <li class="result-item" data-price="{{ $product->priceInCents() }}">
                                            <label class="result-select">
                                                <input type="checkbox" name="items[{{ $item->id }}][id]" value="{{ $item->id }}" @checked($loop->first)>
                                                <span class="sr-only">Include {{ $product->localizedValue('name', app()->getLocale()) }}</span>
                                            </label>
                                            <img src="{{ $product->imageUrl() }}" alt="" width="76" height="76">
                                            <div class="result-item-body">
                                                <a href="{{ route('product', $product->id) }}">{{ $product->localizedValue('name', app()->getLocale()) }}</a>
                                                <span>{{ $product->localizedValue('detail', app()->getLocale()) }}</span>
                                                <span class="result-item-price">{{ number_format((float) $product->price, 2) }} {{ $store['currency'] }}</span>
                                            </div>
                                            <div class="form-field result-qty">
                                                <label class="field-label" for="qty-{{ $item->id }}">Qty</label>
                                                <input class="input" id="qty-{{ $item->id }}" type="number" name="items[{{ $item->id }}][quantity]" value="{{ min($item->quantity, $product->stock, 999) }}" min="1" max="{{ min($product->stock, 999) }}" inputmode="numeric">
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>

                    @error('items')<span class="field-error">{{ $message }}</span>@enderror
                    @error('cart')<span class="field-error" role="alert">{{ $message }}</span>@enderror

                    <div class="results-submit">
                        <div>
                            <strong><span>Selected total</span> <output data-total>{{ number_format($results->sum(fn ($items) => $items->first()->product->price * min($items->first()->quantity, $items->first()->product->stock, 999)), 2) }}</output> {{ $store['currency'] }}</strong>
                            <span>Selected products are added to your basket. You can edit quantities before checkout.</span>
                        </div>
                        @can('place-orders')
                            <button class="button button-primary button-lg" type="submit">Add all to basket</button>
                        @endcan
                    </div>
                </form>

                <aside class="results-aside">
                    <div class="panel">
                        <h2>How this works</h2>
                        <ul class="check-list">
                            <li>@include('components.icon', ['name' => 'check', 'size' => 16]) Only catalogue products with stock</li>
                            <li>@include('components.icon', ['name' => 'check', 'size' => 16]) Quantities capped at available stock</li>
                            <li>@include('components.icon', ['name' => 'check', 'size' => 16]) Nothing is ordered until checkout</li>
                        </ul>
                    </div>
                    <div class="panel">
                        <h2>Not quite right?</h2>
                        <p>Add a little more detail — servings, brands or dietary needs — and build a fresh list.</p>
                        <a class="button button-secondary button-block" href="{{ route('ai.page') }}">Try another prompt</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
