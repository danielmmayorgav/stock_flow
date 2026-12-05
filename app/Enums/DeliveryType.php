<?php

namespace App\Enums;

final class DeliveryType extends Enum
{
    public const HOME = 'domicilio';
    public const PICKUP = 'recoger';

    public static function labels(): array
    {
        return [
            self::HOME => 'A domicilio',
            self::PICKUP => 'Recoger en el local',
        ];
    }
}
