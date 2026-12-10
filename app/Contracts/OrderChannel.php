<?php

namespace App\Contracts;

use App\Models\Order;

/**
 * Canal por el que el cliente envía su pedido al negocio.
 * Hoy: WhatsApp. Mañana podría ser Telegram, correo, etc., sin tocar OrderService.
 */
interface OrderChannel
{
    /** URL a la que se redirige al cliente después de crear el pedido. */
    public function redirectUrl(Order $order): string;
}
