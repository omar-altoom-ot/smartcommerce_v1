@extends('layouts.user')

@section('title', request()->routeIs('ai.page') ? 'Smart shopping assistant' : 'AI shopping list and groceries')
@section('meta_description', $store['description'])
@section('body-class', 'home-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
    <div id="smartcommerce-react" translate="no" data-question="{{ \App\Support\CatalogText::translate(session('question'), app()->getLocale(), 'Please add more details to your request.') }}" data-error="{{ $errors->first('prompt') }}" data-prompt="{{ old('prompt') }}" data-csrf="{{ csrf_token() }}"></div>
@endsection

@push('scripts')
    @vite('resources/js/app.jsx')
@endpush
