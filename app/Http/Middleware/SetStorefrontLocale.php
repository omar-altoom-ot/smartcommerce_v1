<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetStorefrontLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->is('admin', 'admin/*', 'api/*', 'stripe/*')) {
            $locale = $request->cookie('smartcommerce-language', 'en');
            app()->setLocale(in_array($locale, ['en', 'ar'], true) ? $locale : 'en');
        }

        return $next($request);
    }
}
