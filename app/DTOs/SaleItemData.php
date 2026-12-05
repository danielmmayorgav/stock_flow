<?php

namespace App\DTOs;

/** Una línea de venta o de pedido. */
final class SaleItemData
{
    public function __construct(
        public int $productId,
        public int $quantity,
        public ?float $unitPrice = null, // null = usar el precio actual del producto
    ) {
    }

    public static function fromArray(array $item): self
    {
        $price = $item['unit_price'] ?? null;

        return new self(
            (int) $item['product_id'],
            (int) $item['quantity'],
            $price === null || $price === '' ? null : (float) $price,
        );
    }

    /**
     * Agrupa líneas repetidas del mismo producto y precio.
     *
     * @param  self[]  $items
     * @return self[]
     */
    public static function merge(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            $key = $item->productId . '|' . $item->unitPrice;
            if (isset($merged[$key])) {
                $merged[$key] = new self($item->productId, $merged[$key]->quantity + $item->quantity, $item->unitPrice);
            } else {
                $merged[$key] = $item;
            }
        }

        return array_values($merged);
    }
}
