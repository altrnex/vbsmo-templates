<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationMail;
use App\Models\Order;
use App\Models\Product;
use App\Support\ShopMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ShopController extends Controller
{
    private function display(Product $product): array
    {
        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'description' => $product->description,
            'price' => ShopMoney::format($product->price, $product->currency),
            'image' => $product->image ? Storage::disk('public')->url($product->image) : null,
        ];
    }

    public function catalogue()
    {
        $products = Product::where('active', true)->where('currency', config('shop.currency'))
            ->orderBy('name')->get()->map(fn ($product) => $this->display($product));

        return Inertia::render('shop/Catalogue', compact('products'));
    }

    public function product(string $slug)
    {
        $product = Product::where('active', true)->where('currency', config('shop.currency'))
            ->where('slug', $slug)->firstOrFail();

        return Inertia::render('shop/Product', ['product' => $this->display($product)]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->active && $product->currency === config('shop.currency'), 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,999']]);
        $key = 'cart.'.$product->id;
        $quantity = $request->session()->get($key, 0) + (int) $data['quantity'];
        if ($quantity > 999 || ! $product->available($quantity)) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is unavailable.']);
        }
        $request->session()->put($key, $quantity);
        $request->session()->put('order_token', (string) Str::uuid());

        return to_route('shop.cart');
    }

    public function remove(Request $request, int $product)
    {
        $request->session()->forget('cart.'.$product);
        $request->session()->put('order_token', (string) Str::uuid());

        return to_route('shop.cart');
    }

    public function cart(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::whereIntegerInRaw('id', array_keys($cart))->get()->keyBy('id');
        $lines = [];
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            $lines[] = [
                'id' => $id,
                'name' => $product?->name ?? 'Removed product',
                'quantity' => $quantity,
                'available' => $product?->available($quantity) ?? false,
                'amount' => $product ? ShopMoney::format($product->price * $quantity, $product->currency) : null,
            ];
        }

        return Inertia::render('shop/Cart', compact('lines'));
    }

    public function checkout(Request $request)
    {
        if (! $request->session()->get('cart')) {
            return to_route('shop.cart');
        }

        return Inertia::render('shop/Checkout');
    }

    public function place(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $cart = $request->session()->get('cart', []);
        if (! $cart) {
            return to_route('shop.cart');
        }
        $recipient = config('shop.order_email');
        abort_unless(filter_var($recipient, FILTER_VALIDATE_EMAIL), 503, 'Order requests are temporarily unavailable.');
        $currency = config('shop.currency');
        $token = $request->session()->get('order_token');
        $order = DB::transaction(function () use ($data, $cart, $currency, $token) {
            $order = Order::firstOrCreate(['token' => $token], $data + [
                'status' => 'new', 'currency' => $currency, 'total' => 0,
            ]);
            if (! $order->wasRecentlyCreated) {
                return $order;
            }
            $products = Product::whereIntegerInRaw('id', array_keys($cart))->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            $total = 0;
            foreach ($cart as $id => $quantity) {
                $product = $products->get($id);
                if (! $product?->available($quantity)) {
                    throw ValidationException::withMessages(['cart' => 'An item is unavailable. Please update your cart.']);
                }
                $lines[] = [
                    'product_id' => $id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                ];
                $total += $quantity * $product->price;
                if ($product->stock !== null) {
                    $product->decrement('stock', $quantity);
                }
            }
            $order->update(['total' => $total]);
            $order->lines()->createMany($lines);

            return $order;
        });
        $request->session()->forget(['cart', 'order_token']);
        $url = route('shop.receipt', $order->token);
        if (! $order->wasRecentlyCreated) {
            return redirect($url);
        }
        foreach ([$order->email, $recipient] as $email) {
            try {
                Mail::to($email)->send(new ApplicationMail('Order request #'.$order->id, 'Order request details: '.$url));
            } catch (TransportExceptionInterface $exception) {
                report($exception);
            }
        }

        return redirect($url);
    }

    public function receipt(string $token)
    {
        $order = Order::where('token', $token)->firstOrFail();
        $receipt = [
            'number' => $order->id, 'status' => $order->status,
            'total' => ShopMoney::format($order->total, $order->currency),
            'lines' => $order->lines->map(fn ($line) => [
                'name' => $line->name, 'quantity' => $line->quantity,
                'amount' => ShopMoney::format($line->price * $line->quantity, $order->currency),
            ]),
        ];

        return Inertia::render('shop/Receipt', compact('receipt'));
    }
}
