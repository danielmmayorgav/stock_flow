<?php

namespace App\DTOs;

use App\Enums\PaymentMethod;

final class SaleData
{
    /**
     * @param  SaleItemData[]  $items
     */
    public function __construct(
        public string $date,
        public array $items,
        public string $paymentMethod = PaymentMethod::CASH,
        public ?string $customerName = null,
        public ?string $notes = null,
        public ?int $orderId = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['date'],
            array_map([SaleItemData::class, 'fromArray'], $data['items']),
            $data['payment_method'] ?? PaymentMethod::CASH,
            $data['customer_name'] ?? null,
            $data['notes'] ?? null,
            isset($data['order_id']) ? (int) $data['order_id'] : null,
        );
    }
}
