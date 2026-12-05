<?php

namespace App\DTOs;

use App\Enums\MovementType;

/** Movimiento manual de inventario (entrada, salida o ajuste). */
final class InventoryMovementData
{
    public function __construct(
        public int $productId,
        public string $type,
        public int $quantity, // en ajustes: el stock real contado
        public string $date,
        public ?float $unitCost = null,
        public ?string $notes = null,
        public bool $registerExpense = false,
        public bool $updateCost = false,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['product_id'],
            $data['type'],
            (int) $data['quantity'],
            $data['date'],
            isset($data['unit_cost']) && $data['unit_cost'] !== '' ? (float) $data['unit_cost'] : null,
            $data['notes'] ?? null,
            (bool) ($data['register_expense'] ?? false),
            (bool) ($data['update_cost'] ?? false),
        );
    }

    public function isPurchase(): bool
    {
        return $this->type === MovementType::IN;
    }

    /** Cantidad con signo a aplicar sobre el stock actual. */
    public function signedQuantity(int $currentStock): int
    {
        switch ($this->type) {
            case MovementType::IN:
                return $this->quantity;
            case MovementType::OUT:
                return -$this->quantity;
            default: // ajuste: diferencia entre lo contado y lo registrado
                return $this->quantity - $currentStock;
        }
    }
}
