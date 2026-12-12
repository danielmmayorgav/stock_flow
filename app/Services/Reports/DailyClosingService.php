<?php

namespace App\Services\Reports;

use App\Enums\PaymentMethod;
use App\Models\DailyClosing;
use Carbon\Carbon;

/**
 * Caja diaria: cálculo automático (idempotente) y arqueo de efectivo.
 */
class DailyClosingService
{
    public function __construct(private SalesAnalytics $analytics)
    {
    }

    public function calculate(string $date): DailyClosing
    {
        $date = Carbon::parse($date)->toDateString();
        $closing = DailyClosing::firstOrNew(['date' => $date]);

        if (! $closing->exists) {
            $closing->opening_cash = $this->suggestedOpeningCash($date);
        }

        $byProduct = $this->analytics->byProduct($date, $date);
        $salesTotal = $this->analytics->salesTotal($date, $date);
        $salesCash = $this->analytics->salesTotal($date, $date, PaymentMethod::CASH);

        $closing->fill([
            'sales_count' => $this->analytics->salesCount($date, $date),
            'items_sold' => (int) $byProduct->sum('quantity'),
            'sales_total' => $salesTotal,
            'sales_cash' => $salesCash,
            'sales_other' => $salesTotal - $salesCash,
            'cost_of_goods' => $this->analytics->costOfGoods($date, $date),
            'expenses_total' => $this->analytics->expensesTotal($date, $date),
            'expenses_cash' => $this->analytics->expensesTotal($date, $date, PaymentMethod::CASH),
            'inventory_value' => $this->analytics->inventoryValue(),
            'low_stock_count' => $this->analytics->lowStockCount(),
            'products' => $byProduct->values()->all(),
            'calculated_at' => now(),
        ]);
        $closing->recalculateCash();
        $closing->save();

        return $closing;
    }

    public function setOpeningCash(string $date, ?float $openingCash, ?string $notes = null): DailyClosing
    {
        $closing = $this->calculate($date);
        if ($openingCash !== null) {
            $closing->opening_cash = $openingCash;
        }
        if ($notes !== null) {
            $closing->notes = $notes;
        }
        $closing->recalculateCash()->save();

        return $closing;
    }

    /** Arqueo: registra el efectivo contado y cierra el día. */
    public function close(string $date, float $countedCash, ?float $openingCash = null, ?string $notes = null): DailyClosing
    {
        $closing = $this->setOpeningCash($date, $openingCash);
        $closing->close($countedCash, $notes);

        return $closing;
    }

    public function reopen(string $date): DailyClosing
    {
        $closing = $this->calculate($date);
        $closing->reopen();

        return $closing;
    }

    /** La caja abre con lo contado (o esperado) en el último día registrado. */
    private function suggestedOpeningCash(string $date): float
    {
        $previous = DailyClosing::where('date', '<', $date)->orderByDesc('date')->first();

        return $previous ? $previous->closingCash() : 0.0;
    }
}
