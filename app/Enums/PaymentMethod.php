<?php

namespace App\Enums;

final class PaymentMethod extends Enum
{
    public const CASH = 'efectivo';
    public const TRANSFER = 'transferencia';
    public const CARD = 'tarjeta';
    public const OTHER = 'otro';

    public static function labels(): array
    {
        return [
            self::CASH => 'Efectivo',
            self::TRANSFER => 'Transferencia',
            self::CARD => 'Tarjeta',
            self::OTHER => 'Otro',
        ];
    }
}
