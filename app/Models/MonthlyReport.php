<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MonthlyReport extends Model
{
    protected $fillable = [
        'year', 'month', 'sales_count', 'items_sold', 'sales_total', 'cost_of_goods',
        'gross_profit', 'expenses_total', 'net_profit', 'data', 'generated_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'sales_count' => 'integer',
        'items_sold' => 'integer',
        'sales_total' => 'float',
        'cost_of_goods' => 'float',
        'gross_profit' => 'float',
        'expenses_total' => 'float',
        'net_profit' => 'float',
        'data' => 'array',
        'generated_at' => 'datetime',
    ];

    public function scopeForPeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->where(['year' => $year, 'month' => $month]);
    }

    public function isCurrentMonth(): bool
    {
        return $this->year === (int) now()->year && $this->month === (int) now()->month;
    }

    public function isProfitable(): bool
    {
        return $this->net_profit >= 0;
    }
}
