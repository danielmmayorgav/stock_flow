<?php

namespace Tests\Unit;

use App\DTOs\InventoryMovementData;
use App\DTOs\OrderData;
use App\DTOs\SaleItemData;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use PHPUnit\Framework\TestCase;

class DomainObjectsTest extends TestCase
{
    public function test_enum_exposes_values_labels_and_rule()
    {
        $this->assertSame(['efectivo', 'transferencia', 'tarjeta', 'otro'], PaymentMethod::values());
        $this->assertTrue(PaymentMethod::isValid('tarjeta'));
        $this->assertFalse(PaymentMethod::isValid('bitcoin'));
        $this->assertSame('Transferencia', PaymentMethod::label(PaymentMethod::TRANSFER));
        $this->assertSame('in:efectivo,transferencia,tarjeta,otro', PaymentMethod::rule());
    }

    public function test_movement_signed_quantity_by_type()
    {
        $in = new InventoryMovementData(1, MovementType::IN, 5, '2026-12-01');
        $out = new InventoryMovementData(1, MovementType::OUT, 5, '2026-12-01');
        $adjust = new InventoryMovementData(1, MovementType::ADJUSTMENT, 12, '2026-12-01');

        $this->assertSame(5, $in->signedQuantity(20));
        $this->assertSame(-5, $out->signedQuantity(20));
        $this->assertSame(-8, $adjust->signedQuantity(20)); // contó 12, sistema decía 20
    }

    public function test_sale_items_with_same_product_and_price_are_merged()
    {
        $merged = SaleItemData::merge([
            new SaleItemData(1, 2), new SaleItemData(2, 1), new SaleItemData(1, 3), new SaleItemData(1, 1, 500.0),
        ]);

        $this->assertCount(3, $merged);
        $this->assertSame(5, $merged[0]->quantity);
    }

    public function test_pickup_orders_drop_the_address()
    {
        $order = OrderData::fromArray([
            'customer_name' => ' Ana ', 'customer_phone' => '300', 'delivery_type' => 'recoger',
            'address' => 'Calle falsa 123', 'items' => [['product_id' => 1, 'quantity' => 1]],
        ]);

        $this->assertNull($order->address);
        $this->assertSame('Ana', $order->customerName);
        $this->assertFalse($order->isHomeDelivery());
    }
}
