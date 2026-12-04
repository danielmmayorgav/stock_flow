<?php

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Exceptions\Domain\InvalidOrderStateException;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'code', 'customer_name', 'customer_phone', 'delivery_type', 'address',
        'notes', 'total', 'status', 'sale_id',
    ];

    protected $casts = ['total' => 'float'];

    protected $attributes = ['status' => OrderStatus::PENDING];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function isHomeDelivery(): bool
    {
        return $this->delivery_type === DeliveryType::HOME;
    }

    /** Ya se convirtió en venta. */
    public function isProcessed(): bool
    {
        return $this->sale_id !== null;
    }

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::CANCELLED;
    }

    public function ensureNotProcessed(): void
    {
        if ($this->isProcessed()) {
            throw InvalidOrderStateException::alreadyProcessed();
        }
    }

    public function ensureDeliverable(): void
    {
        $this->ensureNotProcessed();
        if ($this->isCancelled()) {
            throw InvalidOrderStateException::cancelled();
        }
    }

    public function recalculateTotal(): self
    {
        $this->update(['total' => $this->items()->sum('subtotal')]);

        return $this;
    }
}
