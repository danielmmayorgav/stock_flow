<?php

namespace App\Services\Reports;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de agregación reutilizadas por la caja diaria, el informe mensual y el dashboard.
 */
class SalesAnalytics
{
    public function salesTotal(string $from, string $to, ?string $paymentMethod = null): float
    {
        return (float) Sale::valid()->between($from, $to)
            ->when($paymentMethod, fn ($q, $m) => $q->where('payment_method', $m))
            ->sum('total');
    }

    public function salesCount(string $from, string $to): int
    {
        return Sale::valid()->between($from, $to)->count();
    }

    public function costOfGoods(string $from, string $to): float
    {
        return (float) Sale::valid()->between($from, $to)->sum('total_cost');
    }

    public function expensesTotal(string $from, string $to, ?string $paymentMethod = null): float
    {
        return (float) Expense::between($from, $to)
            ->when($paymentMethod, fn ($q, $m) => $q->where('payment_method', $m))
            ->sum('amount');
    }

    public function inventoryValue(): float
    {
        return (float) Product::query()->sum(DB::raw('stock * cost'));
    }

    public function lowStockCount(): int
    {
        return Product::lowStock()->count();
    }

    /** Cantidad, ingreso, costo y ganancia por producto en un rango de fechas. */
    public function byProduct(string $from, string $to): Collection
    {
        $stocks = Product::query()->pluck('stock', 'id');

        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.voided', false)
            ->whereBetween('sales.date', [$from, $to])
            ->selectRaw('sale_items.product_id, sale_items.product_name, SUM(sale_items.quantity) as quantity,
                SUM(sale_items.subtotal) as revenue, SUM(sale_items.quantity * sale_items.unit_cost) as cost')
            ->groupBy('sale_items.product_id', 'sale_items.product_name')
            ->get()
            ->map(fn ($r) => [
                'product_id' => $r->product_id,
                'name' => $r->product_name,
                'quantity' => (int) $r->quantity,
                'revenue' => (float) $r->revenue,
                'cost' => (float) $r->cost,
                'profit' => (float) $r->revenue - (float) $r->cost,
                'stock' => $r->product_id ? ($stocks[$r->product_id] ?? null) : null,
            ]);
    }

    /** [fecha => ['count' => n, 'total' => x]] */
    public function salesByDay(string $from, string $to): Collection
    {
        return Sale::valid()->between($from, $to)
            ->selectRaw('date, COUNT(*) as sales_count, SUM(total) as total')
            ->groupBy('date')->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->getRawOriginal('date'), 0, 10) => [
                'count' => (int) $r->sales_count,
                'total' => (float) $r->total,
            ]]);
    }

    /** [fecha => total] */
    public function expensesByDay(string $from, string $to): Collection
    {
        return Expense::between($from, $to)
            ->selectRaw('date, SUM(amount) as total')->groupBy('date')->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->getRawOriginal('date'), 0, 10) => (float) $r->total]);
    }

    public function expensesByCategory(string $from, string $to): Collection
    {
        return Expense::between($from, $to)
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get()
            ->map(fn ($r) => ['category' => $r->category, 'total' => (float) $r->total]);
    }

    public function salesByPaymentMethod(string $from, string $to): Collection
    {
        return Sale::valid()->between($from, $to)
            ->selectRaw('payment_method, SUM(total) as total')->groupBy('payment_method')->get()
            ->map(fn ($r) => ['payment_method' => $r->payment_method, 'total' => (float) $r->total]);
    }
}
