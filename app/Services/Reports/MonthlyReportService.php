<?php

namespace App\Services\Reports;

use App\Models\MonthlyReport;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Informe mensual: ventas contrastadas con egresos para obtener la ganancia del mes.
 */
class MonthlyReportService
{
    public function __construct(private SalesAnalytics $analytics)
    {
    }

    public function generate(int $year, int $month): MonthlyReport
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $from = $start->toDateString();
        $to = $start->copy()->endOfMonth()->toDateString();

        $salesTotal = $this->analytics->salesTotal($from, $to);
        $cost = $this->analytics->costOfGoods($from, $to);
        $expenses = $this->analytics->expensesTotal($from, $to);
        $byProduct = $this->analytics->byProduct($from, $to);

        return MonthlyReport::updateOrCreate(
            ['year' => $year, 'month' => $month],
            [
                'sales_count' => $this->analytics->salesCount($from, $to),
                'items_sold' => (int) $byProduct->sum('quantity'),
                'sales_total' => $salesTotal,
                'cost_of_goods' => $cost,
                'gross_profit' => $salesTotal - $cost,
                'expenses_total' => $expenses,
                'net_profit' => $salesTotal - $expenses,
                'data' => [
                    'days' => $this->dailyBreakdown($from, $to),
                    'products' => $byProduct->sortByDesc('revenue')->values()->all(),
                    'expenses_by_category' => $this->analytics->expensesByCategory($from, $to)->all(),
                    'payment_methods' => $this->analytics->salesByPaymentMethod($from, $to)->all(),
                ],
                'generated_at' => now(),
            ]
        );
    }

    /** Devuelve el informe guardado; el mes en curso (o uno inexistente) se recalcula. */
    public function findOrGenerate(int $year, int $month): MonthlyReport
    {
        $report = MonthlyReport::forPeriod($year, $month)->first();

        return ! $report || $report->isCurrentMonth() ? $this->generate($year, $month) : $report;
    }

    private function dailyBreakdown(string $from, string $to): array
    {
        $sales = $this->analytics->salesByDay($from, $to);
        $expenses = $this->analytics->expensesByDay($from, $to);

        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $key = $day->toDateString();
            $days[] = [
                'date' => $key,
                'sales_count' => $sales[$key]['count'] ?? 0,
                'sales' => $sales[$key]['total'] ?? 0,
                'expenses' => $expenses[$key] ?? 0,
            ];
        }

        return $days;
    }
}
