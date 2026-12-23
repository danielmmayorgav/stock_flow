<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    private function product(array $attrs = []): Product
    {
        $res = $this->post('/api/products', array_merge([
            'name' => 'Café', 'price' => 10000, 'cost' => 6000, 'stock' => 10, 'min_stock' => 2,
        ], $attrs), ['Accept' => 'application/json'])->assertCreated();

        return Product::find($res->json('id'));
    }

    public function test_product_with_image_and_initial_stock()
    {
        $res = $this->post('/api/products', [
            'name' => 'Taza', 'price' => 20000, 'cost' => 9000, 'stock' => 5,
            'image' => UploadedFile::fake()->image('taza.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertNotNull($res->json('image_url'));
        Storage::disk('public')->assertExists($res->json('image_path'));
        $this->assertSame(5, Product::first()->stock);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'entrada', 'quantity' => 5]);
    }

    public function test_sale_discounts_stock_and_void_restores_it()
    {
        $p = $this->product();
        $sale = $this->postJson('/api/sales', [
            'date' => now()->toDateString(), 'payment_method' => 'efectivo',
            'items' => [['product_id' => $p->id, 'quantity' => 3]],
        ])->assertCreated();

        $this->assertEquals(30000, $sale->json('total'));
        $this->assertSame(7, $p->fresh()->stock);

        $this->postJson("/api/sales/{$sale->json('id')}/void")->assertOk();
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_cannot_sell_more_than_stock()
    {
        $p = $this->product(['stock' => 2]);
        $this->postJson('/api/sales', [
            'date' => now()->toDateString(), 'payment_method' => 'efectivo',
            'items' => [['product_id' => $p->id, 'quantity' => 5]],
        ])->assertStatus(422);
        $this->assertSame(2, $p->fresh()->stock);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_daily_cash_calculation_and_closing()
    {
        $p = $this->product();
        $date = now()->toDateString();
        $this->postJson('/api/sales', ['date' => $date, 'payment_method' => 'efectivo', 'items' => [['product_id' => $p->id, 'quantity' => 2]]]);
        $this->postJson('/api/sales', ['date' => $date, 'payment_method' => 'transferencia', 'items' => [['product_id' => $p->id, 'quantity' => 1]]]);
        $this->postJson('/api/expenses', ['date' => $date, 'category' => 'Insumos', 'description' => 'Bolsas', 'amount' => 5000, 'payment_method' => 'efectivo'])->assertCreated();

        $this->putJson("/api/cash/{$date}", ['opening_cash' => 50000])->assertOk();
        $c = $this->getJson("/api/cash/{$date}")->assertOk()->json('closing');

        $this->assertEquals(30000, $c['sales_total']);
        $this->assertEquals(20000, $c['sales_cash']);
        $this->assertEquals(3, $c['items_sold']);
        $this->assertEquals(65000, $c['expected_cash']); // 50000 + 20000 - 5000

        $closed = $this->postJson("/api/cash/{$date}/close", ['counted_cash' => 64000])->assertOk()->json();
        $this->assertTrue($closed['closed']);
        $this->assertEquals(-1000, $closed['difference']);
    }

    public function test_monthly_report_command_compares_sales_and_expenses()
    {
        $p = $this->product();
        $date = now()->startOfMonth()->toDateString();
        $this->postJson('/api/sales', ['date' => $date, 'payment_method' => 'efectivo', 'items' => [['product_id' => $p->id, 'quantity' => 4]]]);
        $this->postJson('/api/expenses', ['date' => $date, 'category' => 'Arriendo', 'description' => 'Local', 'amount' => 15000, 'payment_method' => 'transferencia']);

        $this->artisan('stockflow:monthly', ['year' => now()->year, 'month' => now()->month])->assertSuccessful();
        $r = $this->getJson('/api/reports/' . now()->year . '/' . now()->month)->assertOk()->json();

        $this->assertEquals(40000, $r['sales_total']);
        $this->assertEquals(24000, $r['cost_of_goods']);
        $this->assertEquals(15000, $r['expenses_total']);
        $this->assertEquals(25000, $r['net_profit']);
        $this->assertEquals(4, $r['data']['products'][0]['quantity']);
    }

    public function test_public_order_redirects_to_whatsapp_and_delivery_creates_sale()
    {
        Setting::setMany(['whatsapp_number' => '573001112233']);
        $p = $this->product();
        $hidden = $this->product(['name' => 'Oculto', 'active' => 0]);

        $list = $this->getJson('/api/public/products')->assertOk()->json('products');
        $this->assertCount(1, $list);
        $this->assertArrayNotHasKey('cost', $list[0]);

        $this->postJson('/api/public/orders', [
            'customer_name' => 'Ana', 'customer_phone' => '3001234567', 'delivery_type' => 'domicilio',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('address');

        $res = $this->postJson('/api/public/orders', [
            'customer_name' => 'Ana', 'customer_phone' => '3001234567', 'delivery_type' => 'domicilio',
            'address' => 'Cra 5 # 10-20', 'items' => [['product_id' => $p->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->assertStringStartsWith('https://wa.me/573001112233?text=', $res->json('whatsapp_url'));
        $this->assertStringContainsString(rawurlencode('Cra 5 # 10-20'), $res->json('whatsapp_url'));
        $this->assertSame(10, $p->fresh()->stock); // el pedido no descuenta hasta entregarse

        $this->postJson('/api/public/orders', [
            'customer_name' => 'Luis', 'customer_phone' => '300', 'delivery_type' => 'recoger',
            'items' => [['product_id' => $hidden->id, 'quantity' => 1]],
        ])->assertStatus(422);

        $orderId = $res->json('order.id');
        $this->postJson("/api/orders/{$orderId}/deliver", ['payment_method' => 'efectivo'])->assertOk()->assertJsonPath('status', 'entregado');
        $this->assertSame(8, $p->fresh()->stock);
        $this->postJson("/api/orders/{$orderId}/deliver", ['payment_method' => 'efectivo'])->assertStatus(422);
    }

    public function test_inventory_adjustment_and_purchase_expense()
    {
        $p = $this->product();
        $this->postJson('/api/inventory/movements', [
            'product_id' => $p->id, 'type' => 'entrada', 'quantity' => 5, 'date' => now()->toDateString(),
            'unit_cost' => 5000, 'register_expense' => true,
        ])->assertCreated();
        $this->assertSame(15, $p->fresh()->stock);
        $this->assertDatabaseHas('expenses', ['category' => 'Compra de inventario', 'amount' => 25000]);

        $this->postJson('/api/inventory/movements', [
            'product_id' => $p->id, 'type' => 'ajuste', 'quantity' => 12, 'date' => now()->toDateString(),
        ])->assertCreated()->assertJsonPath('quantity', -3);
        $this->assertSame(12, $p->fresh()->stock);
    }

    public function test_admin_routes_require_auth()
    {
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/dashboard', ['Authorization' => ''])->assertUnauthorized();
    }
}
