<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');
        $locale = $request->getPreferredLanguage(['en', 'ar']);
        app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'en');

        $response = $next($request);
        $response->headers->set('Content-Language', app()->getLocale());
        $response->setVary('Accept-Language', false);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
