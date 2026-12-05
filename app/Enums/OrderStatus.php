<?php

namespace App\Enums;

final class OrderStatus extends Enum
{
    public const PENDING = 'pendiente';
    public const CONFIRMED = 'confirmado';
    public const DELIVERED = 'entregado';
    public const CANCELLED = 'cancelado';

    public static function labels(): array
    {
        return [
            self::PENDING => 'Pendiente',
            self::CONFIRMED => 'Confirmado',
            self::DELIVERED => 'Entregado',
            self::CANCELLED => 'Cancelado',
        ];
    }

    /** Estados a los que se puede cambiar manualmente (entregado solo vía registrar venta). */
    public static function manual(): array
    {
        return [self::PENDING, self::CONFIRMED, self::CANCELLED];
    }
}
