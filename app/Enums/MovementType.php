<?php

namespace App\Enums;

final class MovementType extends Enum
{
    public const IN = 'entrada';
    public const OUT = 'salida';
    public const ADJUSTMENT = 'ajuste';
    public const SALE = 'venta';
    public const VOID = 'anulacion';

    public static function labels(): array
    {
        return [
            self::IN => 'Entrada (compra)',
            self::OUT => 'Salida (merma / daño)',
            self::ADJUSTMENT => 'Ajuste (conteo físico)',
            self::SALE => 'Venta',
            self::VOID => 'Anulación de venta',
        ];
    }

    /** Tipos que el usuario puede registrar a mano (los demás los genera el sistema). */
    public static function manual(): array
    {
        return [self::IN, self::OUT, self::ADJUSTMENT];
    }
}
