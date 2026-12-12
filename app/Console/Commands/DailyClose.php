<?php

namespace App\Console\Commands;

use App\Services\Reports\DailyClosingService;
use App\Support\Money;
use Illuminate\Console\Command;

class DailyClose extends Command
{
    protected $signature = 'stockflow:daily
        {date? : Fecha YYYY-MM-DD (por defecto hoy)}
        {--yesterday : Calcula el día anterior}';

    protected $description = 'Calcula el resumen diario de ventas, caja e inventario';

    public function handle(DailyClosingService $closings): int
    {
        $date = $this->argument('date')
            ?? ($this->option('yesterday') ? now()->subDay() : now())->toDateString();

        $c = $closings->calculate($date);

        $this->table(['Fecha', 'Ventas', 'Unidades', 'Total', 'Egresos', 'Caja esperada'], [[
            $date, $c->sales_count, $c->items_sold, Money::format($c->sales_total),
            Money::format($c->expenses_total), Money::format($c->expected_cash),
        ]]);

        return self::SUCCESS;
    }
}
