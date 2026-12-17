<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => 'Checkout'])
</head>
<body>
<main>
    <h1>Order request</h1>
    <a href="{{ route('shop.cart') }}">Review cart</a>
    @if ($errors->any())
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <form method="post" action="{{ route('shop.place') }}">
        @csrf
        <label>Name <input name="name" type="text" value="{{ old('name') }}" required></label>
        <label>Email <input name="email" type="email" value="{{ old('email') }}" required></label>
        <label>Phone <input name="phone" type="tel" value="{{ old('phone') }}" required></label>
        <label>Address <textarea name="address" required>{{ old('address') }}</textarea></label>
        <label>Comment <textarea name="comment">{{ old('comment') }}</textarea></label>
        <button>Send order request</button>
    </form>
</main>
</body>
</html>
