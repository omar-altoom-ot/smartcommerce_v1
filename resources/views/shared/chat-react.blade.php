@extends($admin ? 'layouts.admin' : 'layouts.user')
@section('title', 'Live support')
@section('content')
<div id="chat-root" translate="no" data-admin="{{ (int) $admin }}" data-id="{{ $customer?->id }}" data-heading="{{ $admin ? ($customer?->name ?? 'Select a conversation to reply.') : 'Store support' }}"></div>
@endsection
