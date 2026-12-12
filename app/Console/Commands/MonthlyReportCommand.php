<?php

namespace App\Console\Commands;

use App\Services\Reports\MonthlyReportService;
use App\Support\Money;
use Illuminate\Console\Command;

class MonthlyReportCommand extends Command
{
    protected $signature = 'stockflow:monthly {year? : Año} {month? : Mes 1-12 (por defecto el mes anterior)}';

    protected $description = 'Genera el informe mensual de ventas vs. egresos';

    public function handle(MonthlyReportService $reports): int
    {
        $ref = now()->subMonthNoOverflow();
        $year = (int) ($this->argument('year') ?? $ref->year);
        $month = (int) ($this->argument('month') ?? $ref->month);

        $r = $reports->generate($year, $month);

        $this->table(['Periodo', 'Ventas', 'Egresos', 'Ganancia'], [[
            sprintf('%04d-%02d', $year, $month),
            Money::format($r->sales_total), Money::format($r->expenses_total), Money::format($r->net_profit),
        ]]);

        return self::SUCCESS;
    }
}
