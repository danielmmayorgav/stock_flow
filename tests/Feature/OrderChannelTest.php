<?php

namespace Tests\Feature;

use App\Contracts\OrderChannel;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Gracias a la interfaz OrderChannel, el canal de pedidos se puede reemplazar sin tocar el servicio. */
class OrderChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_channel_can_be_swapped()
    {
        $this->app->bind(OrderChannel::class, fn () => new class implements OrderChannel {
            public function redirectUrl(Order $order): string
            {
                return "https://example.test/pedido/{$order->code}";
            }
        });

        $p = Product::create(['name' => 'Pan', 'price' => 1000, 'stock' => 5]);

        $res = $this->postJson('/api/public/orders', [
            'customer_name' => 'Ana', 'customer_phone' => '300', 'delivery_type' => 'recoger',
            'items' => [['product_id' => $p->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->assertSame('https://example.test/pedido/' . $res->json('order.code'), $res->json('whatsapp_url'));
        $this->assertEquals(2000, $res->json('order.total'));
    }
}
