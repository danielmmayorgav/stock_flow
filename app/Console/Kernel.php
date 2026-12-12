<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Cálculo diario de ventas, caja e inventario (cerca de la medianoche)
        $schedule->command('stockflow:daily')->dailyAt('23:55');

        // El día 1 de cada mes se genera el informe del mes anterior
        $schedule->command('stockflow:monthly')->monthlyOn(1, '00:15');

        // Recalcula el día anterior a primera hora por si hubo ventas tardías
        $schedule->command('stockflow:daily', ['--yesterday'])->dailyAt('00:05');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
