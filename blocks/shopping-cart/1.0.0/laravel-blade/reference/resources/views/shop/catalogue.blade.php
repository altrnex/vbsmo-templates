<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => 'Shop'])
</head>
<body>
<main>
    <h1>Shop</h1>
    <a href="{{ route('shop.cart') }}">Cart</a>
    @forelse ($products as $product)
        <article>
            <h2><a href="{{ route('shop.product', $product['slug']) }}">{{ $product['name'] }}</a></h2>
            <p>{{ $product['price'] }}</p>
        </article>
    @empty
        <p>No products available.</p>
    @endforelse
</main>
</body>
</html>
