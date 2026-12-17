<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => 'Order request'])
</head>
<body>
<main>
    <h1>Order request #{{ $receipt['number'] }}</h1>
    <p>Status: {{ $receipt['status'] }}</p>
    <ul>
        @foreach ($receipt['lines'] as $line)
            <li>{{ $line['name'] }} × {{ $line['quantity'] }} — {{ $line['amount'] }}</li>
        @endforeach
    </ul>
    <p>Total: {{ $receipt['total'] }}</p>
</main>
</body>
</html>
