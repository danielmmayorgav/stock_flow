<?php

namespace App\Services\Inventory;

use App\DTOs\InventoryMovementData;
use App\Enums\MovementType;
use App\Exceptions\Domain\InsufficientStockException;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Único punto por el que cambia el stock: cada variación queda en el kardex.
 */
class InventoryService
{
    /**
     * Aplica una variación con signo (+ entra, - sale). Debe ejecutarse dentro de una transacción.
     */
    public function move(
        Product $product,
        string $type,
        int $quantity,
        string $date,
        ?int $userId = null,
        ?string $reference = null,
        ?string $notes = null,
        ?float $unitCost = null
    ): InventoryMovement {
        /** @var Product $locked */
        $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

        if (! $locked->canApply($quantity)) {
            throw InsufficientStockException::for($locked);
        }

        $locked->stock += $quantity;
        $locked->save();
        $product->stock = $locked->stock;

        return $locked->movements()->create([
            'user_id' => $userId,
            'date' => $date,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $locked->stock,
            'unit_cost' => $unitCost ?? $locked->cost,
            'reference' => $reference,
            'notes' => $notes,
        ]);
    }

    /** Movimiento manual desde el panel (entrada, salida o ajuste por conteo). */
    public function register(InventoryMovementData $data, ?int $userId = null): InventoryMovement
    {
        return DB::transaction(function () use ($data, $userId) {
            $product = Product::findOrFail($data->productId);

            if ($data->isPurchase() && $data->unitCost !== null && $data->updateCost) {
                $product->update(['cost' => $data->unitCost]);
            }

            $movement = $this->move(
                $product,
                $data->type,
                $data->signedQuantity($product->stock),
                $data->date,
                $userId,
                $data->type === MovementType::ADJUSTMENT ? 'Conteo físico' : null,
                $data->notes,
                $data->unitCost
            );

            if ($data->isPurchase() && $data->registerExpense && $data->unitCost) {
                Expense::create([
                    'date' => $data->date,
                    'category' => Expense::PURCHASE_CATEGORY,
                    'description' => "Compra {$data->quantity} x {$product->name}",
                    'amount' => $data->quantity * $data->unitCost,
                    'payment_method' => 'efectivo',
                    'user_id' => $userId,
                ]);
            }

            return $movement;
        });
    }
}
