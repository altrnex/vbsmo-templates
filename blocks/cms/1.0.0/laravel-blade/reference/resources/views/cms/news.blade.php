<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => 'News'])
</head>
<body>
<main>
    <h1>News</h1>
    @foreach ($posts as $post)
        <article><h2><a href="{{ route('cms.post', $post->slug) }}">{{ $post->title }}</a></h2>
            <p>{{ $post->excerpt }}</p>
        </article>
    @endforeach
    {{ $posts->links() }}
</main>
</body>
</html>
