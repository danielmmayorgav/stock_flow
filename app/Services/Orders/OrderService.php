<?php

namespace App\Services\Orders;

use App\Contracts\OrderChannel;
use App\DTOs\OrderData;
use App\DTOs\SaleData;
use App\DTOs\SaleItemData;
use App\Enums\OrderStatus;
use App\Exceptions\Domain\ProductUnavailableException;
use App\Models\Order;
use App\Models\Product;
use App\Services\Sales\SaleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private SaleService $sales,
        private OrderChannel $channel,
    ) {
    }

    /**
     * Crea el pedido con los precios vigentes (nunca los del cliente) y devuelve
     * el pedido junto con la URL del canal (WhatsApp) a la que se redirige.
     *
     * @return array{order: Order, redirect_url: string}
     */
    public function place(OrderData $data): array
    {
        $order = DB::transaction(function () use ($data) {
            $order = Order::create([
                'code' => $this->newCode(),
                'customer_name' => $data->customerName,
                'customer_phone' => $data->customerPhone,
                'delivery_type' => $data->deliveryType,
                'address' => $data->address,
                'notes' => $data->notes,
                'total' => 0,
            ]);

            foreach (SaleItemData::merge($data->items) as $item) {
                $product = Product::active()->find($item->productId);
                if (! $product) {
                    throw ProductUnavailableException::notFound();
                }
                if (! $product->hasStock($item->quantity)) {
                    throw ProductUnavailableException::notEnough($product->name, $product->stock);
                }
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $product->price,
                    'subtotal' => $item->quantity * $product->price,
                ]);
            }

            return $order->recalculateTotal()->load('items');
        });

        return ['order' => $order, 'redirect_url' => $this->channel->redirectUrl($order)];
    }

    public function changeStatus(Order $order, string $status): Order
    {
        $order->ensureNotProcessed();
        $order->update(['status' => $status]);

        return $order->load('items');
    }

    /** Entrega el pedido: lo registra como venta (descuenta inventario) y lo cierra. */
    public function deliver(Order $order, string $paymentMethod, ?string $date = null, ?int $userId = null): Order
    {
        $order->ensureDeliverable();

        return DB::transaction(function () use ($order, $paymentMethod, $date, $userId) {
            $items = $order->items
                ->filter(fn ($i) => $i->product_id)
                ->map(fn ($i) => new SaleItemData($i->product_id, $i->quantity, $i->unit_price))
                ->values()->all();

            $sale = $this->sales->create(new SaleData(
                $date ?? now()->toDateString(),
                $items,
                $paymentMethod,
                $order->customer_name,
                "Pedido web #{$order->code}",
                $order->id,
            ), $userId);

            $order->update(['status' => OrderStatus::DELIVERED, 'sale_id' => $sale->id]);

            return $order->load('items', 'sale');
        });
    }

    private function newCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (Order::where('code', $code)->exists());

        return $code;
    }
}
