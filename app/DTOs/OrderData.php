<?php

namespace App\DTOs;

use App\Enums\DeliveryType;

/** Pedido hecho por un cliente desde la tienda pública. */
final class OrderData
{
    /**
     * @param  SaleItemData[]  $items
     */
    public function __construct(
        public string $customerName,
        public string $customerPhone,
        public string $deliveryType,
        public array $items,
        public ?string $address = null,
        public ?string $notes = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $isHome = $data['delivery_type'] === DeliveryType::HOME;

        return new self(
            trim($data['customer_name']),
            trim($data['customer_phone']),
            $data['delivery_type'],
            array_map([SaleItemData::class, 'fromArray'], $data['items']),
            $isHome ? trim($data['address']) : null, // la dirección solo aplica a domicilios
            $data['notes'] ?? null,
        );
    }

    public function isHomeDelivery(): bool
    {
        return $this->deliveryType === DeliveryType::HOME;
    }
}
