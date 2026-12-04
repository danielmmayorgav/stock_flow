<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Para modelos con columna `date`: filtros por día y por rango. */
trait HasDateRange
{
    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween($this->qualifyColumn('date'), [$from, $to]);
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate($this->qualifyColumn('date'), $date);
    }
}
