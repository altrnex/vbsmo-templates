@production
@if (config('analytics.yandex_verification'))
<meta name="yandex-verification" content="{{ config('analytics.yandex_verification') }}">
@endif
@if (config('analytics.google_verification'))
<meta name="google-site-verification" content="{{ config('analytics.google_verification') }}">
@endif
@if (config('analytics.metrika'))
<script>
    window.ym = window.ym || function () { (window.ym.a = window.ym.a || []).push(arguments); };
    window.ym.l = Date.now();
    ym({{ Illuminate\Support\Js::from(config('analytics.metrika')) }}, 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true });
</script>
<script async src="https://mc.yandex.ru/metrika/tag.js"></script>
@endif
@if (config('analytics.google'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode(config('analytics.google')) }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', {{ Illuminate\Support\Js::from(config('analytics.google')) }});
</script>
@endif
@endproduction
