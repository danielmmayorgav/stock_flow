<?php

namespace App\Services\Sales;

use App\DTOs\SaleData;
use App\DTOs\SaleItemData;
use App\Enums\MovementType;
use App\Exceptions\Domain\ProductUnavailableException;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function create(SaleData $data, ?int $userId = null): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $sale = Sale::create([
                'date' => $data->date,
                'user_id' => $userId,
                'order_id' => $data->orderId,
                'customer_name' => $data->customerName,
                'payment_method' => $data->paymentMethod,
                'notes' => $data->notes,
                'total' => 0,
                'total_cost' => 0,
            ]);

            foreach (SaleItemData::merge($data->items) as $item) {
                $this->addItem($sale, $item, $data->date, $userId);
            }

            return $sale->recalculateTotals()->load('items');
        });
    }

    /** Anula la venta y devuelve las unidades al inventario. */
    public function void(Sale $sale, ?int $userId = null): Sale
    {
        if ($sale->isVoided()) {
            return $sale;
        }

        return DB::transaction(function () use ($sale, $userId) {
            foreach ($sale->items()->with('product')->get() as $item) {
                if ($item->product) {
                    $this->inventory->move($item->product, MovementType::VOID, $item->quantity, now()->toDateString(), $userId, "Anulación venta #{$sale->id}");
                }
            }
            $sale->update(['voided' => true]);

            return $sale->fresh('items');
        });
    }

    private function addItem(Sale $sale, SaleItemData $item, string $date, ?int $userId): void
    {
        $product = Product::find($item->productId);
        if (! $product) {
            throw ProductUnavailableException::notFound();
        }
        $price = $item->unitPrice ?? $product->price;

        $sale->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $item->quantity,
            'unit_price' => $price,
            'unit_cost' => $product->cost,
            'subtotal' => round($item->quantity * $price, 2),
        ]);

        $this->inventory->move($product, MovementType::SALE, -$item->quantity, $date, $userId, "Venta #{$sale->id}");
    }
}
