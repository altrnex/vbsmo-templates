<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => 'Cart'])
</head>
<body>
<main>
    <h1>Cart</h1>
    <a href="{{ route('shop.catalogue') }}">Continue shopping</a>
    @forelse ($lines as $line)
        <p>{{ $line['name'] }} × {{ $line['quantity'] }} — {{ $line['amount'] }}</p>
        @unless ($line['available'])<p>Unavailable</p>@endunless
        <form method="post" action="{{ route('shop.remove', $line['id']) }}">
            @csrf
            @method('DELETE')
            <button>Remove {{ $line['name'] }}</button>
        </form>
    @empty
        <p>Your cart is empty.</p>
    @endforelse
    @if ($lines && !in_array(false, array_column($lines, 'available'), true))
        <a href="{{ route('shop.checkout') }}">Checkout</a>
    @endif
</main>
</body>
</html>
