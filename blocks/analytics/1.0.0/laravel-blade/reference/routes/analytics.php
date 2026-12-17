<?php

use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', function () {
    $urls = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods())
            && $route->uri() !== 'sitemap.xml'
            && ! str_contains($route->uri(), '{')
            && ! $route->getDomain()
            && in_array('web', $route->gatherMiddleware())
            && ! array_diff($route->gatherMiddleware(), ['web']))
        ->map(fn ($route) => url($route->uri()))
        ->unique();

    return response()->view('analytics.sitemap', compact('urls'))
        ->header('Content-Type', 'application/xml; charset=UTF-8');
});
