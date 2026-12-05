<?php

namespace App\Exceptions\Domain;

use App\Models\Product;

final class InsufficientStockException extends StockFlowException
{
    protected string $field = 'stock';

    public static function for(Product $product): self
    {
        return new self("Stock insuficiente para \"{$product->name}\" (disponible: {$product->stock}).");
    }
}
