<?php

namespace App\Exceptions\Domain;

final class ProductUnavailableException extends StockFlowException
{
    protected string $field = 'items';

    public static function notFound(): self
    {
        return new self('Uno de los productos ya no está disponible.');
    }

    public static function notEnough(string $name, int $available): self
    {
        return new self("Solo hay {$available} unidad(es) disponibles de \"{$name}\".");
    }
}
