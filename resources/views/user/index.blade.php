@extends('layouts.user')

@section('title', $aiConfigured ? 'AI shopping list and groceries' : 'Smart shopping list and groceries')
@section('meta_description', $store['description'])
@section('body-class', 'home-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
    @php($dishes = ['Mansaf' => 'منسف', 'Maqluba' => 'مقلوبة', 'Musakhan' => 'مسخن', 'Molokhia' => 'ملوخية'])
    <section class="market-hero" id="smart-list" aria-labelledby="market-title">
        <div class="container market-hero-grid">
            <div class="market-hero-copy">
                <h1 class="market-title" id="market-title">Name the dish. We’ll find the ingredients.</h1>
                <p class="market-intro">Tell us the dish. We’ll find its ingredients so you can choose what goes in your basket.</p>
                <div class="market-smart-form">
                    @if(session('question'))
                        <div class="smart-question" role="status"><span class="smart-question-icon">@include('components.icon', ['name' => 'spark', 'size' => 18])</span><div><strong>{{ session('question') }}</strong><span>Add the detail below and we will finish the list.</span></div></div>
                    @endif
                        @if(auth()->check() && auth()->user()->cannot('skip-smart-list-daily-limit'))
                            <p class="smart-limit">Up to 3 requests per day. Resets at midnight, Amman time. Each submitted request counts.</p>
                        @endif
                        @error('prompt')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        <form method="post" action="{{ route('smart-list') }}" class="smart-form" data-guest="{{ auth()->guest() ? 1 : 0 }}" data-login="{{ route('login') }}">
                            @csrf
                            <label class="field-label" for="smart-prompt">Describe what you need</label>
                            <textarea class="textarea smart-textarea" id="smart-prompt" name="prompt" dir="auto" rows="4" maxlength="1000" required placeholder="منسف لـ 6 أشخاص، مقلوبة أو مسخّن">{{ old('prompt') }}</textarea>
                            <div class="dish-chips">
                                @foreach($dishes as $label => $dish)
                                    <button type="button" data-dish="{{ $dish }}">{{ $label }}</button>
                                @endforeach
                            </div>
                            <div class="smart-form-footer">
                                <div><label class="field-label" for="servings">Servings</label>
                                    <div class="serving-counter">
                                        <button type="button" data-step="-1" aria-label="Fewer servings">−</button>
                                        <input id="servings" type="number" name="servings" min="1" max="100" required value="{{ old('servings', 4) }}">
                                        <button type="button" data-step="1" aria-label="More servings">+</button>
                                    </div>
                                </div>
                                <button class="button button-primary" type="submit">Build my list</button>
                            </div>
                            @guest<p class="smart-limit">Sign in to build your shopping list.</p>@endguest
                            <p role="status" data-preparing hidden></p>
                        </form>
                </div>
                <a class="button button-secondary" href="{{ route('browse') }}">Browse groceries</a>
            </div>
            <div class="market-hero-image">
                <img src="{{ asset('images/home/store-selection.jpg') }}" alt="Milk, rice, chicken, juice, frozen peas, an apple, chocolate and pita bread beside a shopping basket" width="1536" height="1024" fetchpriority="high">
                <div class="dish-preview"><small>Example list</small><strong>Mansaf</strong><span>Lamb, jameed, rice and yogurt</span></div>
            </div>
        </div>
    </section>

    <section class="container dish-steps" aria-labelledby="steps-title">
        <h2 id="steps-title">How it works</h2>
        <ol><li>Name your dish</li><li>Review your ingredients</li><li>Add to your basket</li></ol>
    </section>
    <section id="dishes" class="home-section" aria-labelledby="dishes-title">
        <div class="container"><div class="home-heading"><h2 id="dishes-title">Popular dishes</h2></div>
            <div class="dish-grid">
                @foreach($dishes as $label => $dish)
                    <button type="button" class="dish-card" data-dish="{{ $dish }}">
                        <img src="{{ asset('images/home/'.strtolower($label).'.jpg') }}" width="320" height="320" alt="" loading="lazy">
                        <strong>{{ $label }}</strong>
                    </button>
                @endforeach
            </div>
        </div>
    </section>
    <section class="home-section" id="categories" aria-labelledby="category-title">
        <div class="container">
            <div class="home-heading">
                <h2 id="category-title">Shop by aisle</h2>
                <a class="market-section-link" href="{{ route('home') }}#categories">Explore all categories</a>
            </div>
            <div class="market-categories">
                @forelse($categories as $category)
                    <a class="market-category" href="{{ route('category.show', $category) }}">
                        <span class="market-category-image"><img src="{{ $category->imageUrl() }}" width="120" height="120" loading="lazy" alt=""></span>
                        <span class="market-category-name" dir="auto">{{ $category->localizedValue('name', app()->getLocale()) }}</span>
                        <span class="market-category-count">{{ number_format($category->active_products_count) }} {{ \Illuminate\Support\Str::plural('product', $category->active_products_count) }}</span>
                    </a>
                @empty
                    <p>Our aisles are being prepared. Check back soon.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="home-section market-featured" aria-labelledby="featured-title">
        <div class="container">
            <div class="home-heading">
                <h2 id="featured-title">Featured products</h2>
                <a class="market-section-link" href="{{ route('browse') }}">Shop all products</a>
            </div>
            <div class="product-grid">
                @forelse($featured as $product)
                    @include('components.product-card', ['product' => $product])
                @empty
                    <p>Fresh picks are coming soon.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="home-section" aria-labelledby="arrivals-title">
        <div class="container">
            <div class="home-heading">
                <h2 id="arrivals-title">New on the shelves</h2>
                <a class="market-section-link" href="{{ route('browse', ['sort' => 'latest']) }}">See all new arrivals</a>
            </div>
            <div class="product-grid">
                @forelse($newArrivals as $product)
                    @include('components.product-card', ['product' => $product])
                @empty
                    <p>New arrivals are on their way.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="market-benefits" aria-label="Shopping with SmartCommerce">
        <div class="container">
            <span>@include('components.icon', ['name' => 'truck', 'size' => 20]) Local delivery</span>
            <span>@include('components.icon', ['name' => 'shield', 'size' => 20]) Cash on delivery</span>
            <span>Fresh groceries</span>
        </div>
    </section>
@endsection
