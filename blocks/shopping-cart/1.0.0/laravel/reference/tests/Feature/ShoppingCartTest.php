<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Mail\ApplicationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_request_notifies_customer_and_shop_and_appears_in_admin(): void
    {
        config(['shop.order_email' => 'shop@example.test']);
        Mail::fake();
        $item = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 12550, 'stock' => 3]);
        $this->get('/shop')->assertOk()->assertSee('Tea');
        $this->get('/shop/tea')->assertOk()->assertSee('Tea');
        $this->post('/cart/'.$item->id, ['quantity' => 2])->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('Tea');
        $this->get('/checkout')->assertOk();
        $response = $this->post('/checkout', [
            'name' => 'Anna', 'email' => 'anna@example.test', 'phone' => '123456',
            'address' => '10 Market Street', 'comment' => 'Ring the bell',
        ]);
        $order = Order::sole();
        $response->assertRedirect(route('shop.receipt', $order->token))->assertSessionMissing('cart');
        $this->assertSame('new', $order->status);
        $this->assertEquals(25100, $order->total);
        $this->assertSame(config('shop.currency'), $order->currency);
        $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $item->id, 'price' => 12550, 'quantity' => 2]);
        $this->assertSame(1, $item->fresh()->stock);
        $this->get('/order/'.$order->token)->assertOk()->assertSee('Tea');
        $this->get('/order/'.$order->id)->assertNotFound();
        Mail::assertSent(ApplicationMail::class, 2);
        foreach (['anna@example.test', 'shop@example.test'] as $email) {
            Mail::assertSent(ApplicationMail::class, fn ($mail) => $mail->hasTo($email) && str_contains($mail->body, $order->token));
        }
        Mail::assertNothingQueued();
        $admin = User::whereEmail(config('admin.email'))->firstOrFail();
        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertSee('anna@example.test');
        Livewire::test(ManageOrders::class)
            ->callAction(TestAction::make('edit')->table($order), data: ['status' => 'confirmed'])
            ->assertHasNoFormErrors();
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_stock_is_rechecked_before_an_order_is_created(): void
    {
        config(['shop.order_email' => 'shop@example.test']);
        Mail::fake();
        $item = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 100, 'stock' => 1]);
        $this->post('/cart/'.$item->id, ['quantity' => 1])->assertRedirect('/cart');
        $item->update(['stock' => 0]);
        $this->post('/checkout', [
            'name' => 'Anna', 'email' => 'anna@example.test', 'phone' => '123456', 'address' => '10 Market Street',
        ])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        Mail::assertNothingSent();
    }

    public function test_cancel_restocks_once(): void
    {
        config(['shop.order_email' => 'shop@example.test']);
        Mail::fake();
        $item = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 100, 'stock' => 3]);
        $this->post('/cart/'.$item->id, ['quantity' => 2])->assertRedirect('/cart');
        $this->post('/checkout', [
            'name' => 'Anna', 'email' => 'anna@example.test', 'phone' => '123456', 'address' => '10 Market Street',
        ]);
        $order = Order::sole();
        $this->assertSame(1, $item->fresh()->stock);
        $this->actingAs(User::whereEmail(config('admin.email'))->firstOrFail());
        foreach ([1, 2] as $attempt) {
            Livewire::test(ManageOrders::class)
                ->callAction(TestAction::make('edit')->table($order), data: ['status' => 'cancelled'])
                ->assertHasNoFormErrors();
            $this->assertSame('cancelled', $order->fresh()->status);
            $this->assertSame(3, $item->fresh()->stock, "Stock after cancellation attempt {$attempt}");
        }
    }
}
