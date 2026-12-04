<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyClosing extends Model
{
    protected $fillable = [
        'date', 'opening_cash', 'sales_count', 'items_sold', 'sales_total', 'sales_cash',
        'sales_other', 'cost_of_goods', 'expenses_total', 'expenses_cash', 'expected_cash',
        'counted_cash', 'difference', 'inventory_value', 'low_stock_count', 'products',
        'notes', 'closed', 'calculated_at',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'opening_cash' => 'float',
        'sales_count' => 'integer',
        'items_sold' => 'integer',
        'sales_total' => 'float',
        'sales_cash' => 'float',
        'sales_other' => 'float',
        'cost_of_goods' => 'float',
        'expenses_total' => 'float',
        'expenses_cash' => 'float',
        'expected_cash' => 'float',
        'counted_cash' => 'float',
        'difference' => 'float',
        'inventory_value' => 'float',
        'low_stock_count' => 'integer',
        'products' => 'array',
        'closed' => 'boolean',
        'calculated_at' => 'datetime',
    ];

    /** Efectivo esperado = base + ventas en efectivo − egresos en efectivo; y diferencia del arqueo. */
    public function recalculateCash(): self
    {
        $this->expected_cash = (float) $this->opening_cash + (float) $this->sales_cash - (float) $this->expenses_cash;
        $this->difference = $this->counted_cash === null ? null : $this->counted_cash - $this->expected_cash;

        return $this;
    }

    public function close(float $countedCash, ?string $notes = null): self
    {
        $this->counted_cash = $countedCash;
        $this->notes = $notes ?? $this->notes;
        $this->closed = true;
        $this->recalculateCash()->save();

        return $this;
    }

    public function reopen(): self
    {
        $this->closed = false;
        $this->counted_cash = null;
        $this->recalculateCash()->save();

        return $this;
    }

    /** Efectivo con el que terminó el día (contado si hubo arqueo, si no el esperado). */
    public function closingCash(): float
    {
        return (float) ($this->counted_cash ?? $this->expected_cash);
    }

    public function grossProfit(): float
    {
        return $this->sales_total - $this->cost_of_goods;
    }
}
