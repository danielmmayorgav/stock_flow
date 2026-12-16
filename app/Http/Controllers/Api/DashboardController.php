<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\Reports\SalesAnalytics;

class DashboardController extends Controller
{
    public function __invoke(SalesAnalytics $analytics)
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $last7 = collect(range(6, 0))->map(function ($i) use ($analytics) {
            $d = now()->subDays($i)->toDateString();

            return ['date' => $d, 'total' => $analytics->salesTotal($d, $d)];
        });

        $monthSales = $analytics->salesTotal($monthStart, $today);
        $monthExpenses = $analytics->expensesTotal($monthStart, $today);

        return [
            'today' => [
                'sales_total' => $analytics->salesTotal($today, $today),
                'sales_count' => $analytics->salesCount($today, $today),
                'expenses_total' => $analytics->expensesTotal($today, $today),
                'top_products' => $analytics->byProduct($today, $today)->sortByDesc('quantity')->take(5)->values(),
            ],
            'month' => [
                'sales_total' => $monthSales,
                'expenses_total' => $monthExpenses,
                'profit' => $monthSales - $monthExpenses,
            ],
            'last7' => $last7,
            'inventory' => [
                'products' => Product::count(),
                'active' => Product::active()->count(),
                'value' => $analytics->inventoryValue(),
                'low_stock' => Product::lowStock()->orderBy('stock')->limit(10)
                    ->get(['id', 'name', 'stock', 'min_stock', 'image_path']),
            ],
            'pending_orders' => Order::where('status', OrderStatus::PENDING)->count(),
        ];
    }
}
