@production
@if (config('analytics.notice') && (config('analytics.metrika') || config('analytics.google')))
<aside>
    {{ __('This site uses analytics cookies.') }}
    @if (collect(Route::getRoutes()->getRoutes())->contains(fn ($route) => $route->uri() === 'privacy' && in_array('GET', $route->methods())))
        <a href="{{ url('/privacy') }}">{{ __('Privacy policy') }}</a>
    @endif
</aside>
@endif
@endproduction
