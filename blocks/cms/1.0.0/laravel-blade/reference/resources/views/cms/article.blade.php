<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body>
<main>
    <article>
        <h1>{{ $title }}</h1>
        @if ($cover)<img src="{{ $cover }}" alt="">@endif
        {!! $body !!}
    </article>
</main>
</body>
</html>
