<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $product['name']])
</head>
<body>
<main>
    <a href="{{ route('shop.catalogue') }}">Shop</a>
    <h1>{{ $product['name'] }}</h1>
    @if ($product['image'])<img src="{{ $product['image'] }}" alt="">@endif
    <p>{{ $product['description'] }}</p>
    <p>{{ $product['price'] }}</p>
    <form method="post" action="{{ route('shop.add', $product['id']) }}">
        @csrf
        <label>Quantity <input type="number" name="quantity" min="1" max="999" value="1" required></label>
        @error('quantity')<p>{{ $message }}</p>@enderror
        <button>Add to cart</button>
    </form>
</main>
</body>
</html>
