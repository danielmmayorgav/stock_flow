<?php

namespace App\Services\Orders;

use App\Contracts\OrderChannel;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Money;

/** Construye el enlace wa.me con el pedido ya redactado para el WhatsApp del negocio. */
final class WhatsAppOrderChannel implements OrderChannel
{
    public function redirectUrl(Order $order): string
    {
        $number = preg_replace('/\D+/', '', (string) Setting::value('whatsapp_number'));

        return "https://wa.me/{$number}?text=" . rawurlencode($this->message($order));
    }

    public function message(Order $order): string
    {
        $lines = [
            'Hola ' . Setting::value('business_name') . ', quiero hacer un pedido 🛒',
            "*Pedido #{$order->code}*",
            '',
        ];
        foreach ($order->items as $item) {
            $lines[] = "• {$item->quantity} x {$item->product_name} — " . Money::format($item->subtotal);
        }
        array_push($lines, '', '*Total: ' . Money::format($order->total) . '*', '',
            "Nombre: {$order->customer_name}",
            "Teléfono: {$order->customer_phone}",
        );

        if ($order->isHomeDelivery()) {
            $lines[] = 'Entrega: A domicilio';
            $lines[] = "Dirección: {$order->address}";
        } else {
            $lines[] = 'Entrega: Recoger en el local';
        }
        if ($order->notes) {
            $lines[] = "Notas: {$order->notes}";
        }

        return implode("\n", $lines);
    }
}
