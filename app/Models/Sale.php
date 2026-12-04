<?php

namespace App\Models;

use App\Models\Concerns\HasDateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasDateRange;

    protected $fillable = [
        'date', 'user_id', 'order_id', 'customer_name', 'payment_method',
        'total', 'total_cost', 'voided', 'notes',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'total' => 'float',
        'total_cost' => 'float',
        'voided' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function isVoided(): bool
    {
        return $this->voided;
    }

    /** Recalcula total y costo a partir de sus líneas. */
    public function recalculateTotals(): self
    {
        $items = $this->items()->get();
        $this->update([
            'total' => round($items->sum('subtotal'), 2),
            'total_cost' => round($items->sum(fn (SaleItem $i) => $i->totalCost()), 2),
        ]);

        return $this;
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('voided', false);
    }
}
