<?php

namespace App\Exceptions\Domain;

final class InvalidOrderStateException extends StockFlowException
{
    protected string $field = 'status';

    public static function alreadyProcessed(): self
    {
        return new self('El pedido ya fue registrado como venta.');
    }

    public static function cancelled(): self
    {
        return new self('El pedido está cancelado.');
    }
}
