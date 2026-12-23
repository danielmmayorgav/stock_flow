<?php

namespace Database\Seeders;

use App\DTOs\SaleData;
use App\DTOs\SaleItemData;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Exceptions\Domain\StockFlowException;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Reports\DailyClosingService;
use App\Services\Sales\SaleService;
use Illuminate\Database\Seeder;

/** Datos de ejemplo: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(InventoryService $inventory, SaleService $sales, DailyClosingService $closings)
    {
        $user = User::first();
        $cat = fn ($n) => Category::firstOrCreate(['name' => $n])->id;

        $items = [
            ['Café molido 500g', 'Alimentos', 18000, 11000, 40],
            ['Chocolate artesanal', 'Alimentos', 9500, 5200, 60],
            ['Jugo natural 1L', 'Bebidas', 7000, 3500, 30],
            ['Té de hierbas', 'Bebidas', 6500, 3000, 25],
            ['Taza de cerámica', 'Accesorios', 22000, 12000, 15],
            ['Bolsa ecológica', 'Accesorios', 8000, 3500, 4],
        ];

        $products = [];
        $start = now()->subDays(20)->toDateString();
        foreach ($items as [$name, $category, $price, $cost, $stock]) {
            $p = Product::firstOrCreate(['name' => $name], [
                'category_id' => $cat($category),
                'description' => "Producto de ejemplo: {$name}.",
                'price' => $price, 'cost' => $cost, 'min_stock' => 5, 'stock' => 0,
            ]);
            if ($p->stock === 0) {
                $inventory->move($p, MovementType::IN, $stock + 30, $start, $user->id, 'Stock inicial');
            }
            $products[] = $p;
        }

        for ($i = 14; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            for ($n = 0; $n < rand(2, 5); $n++) {
                $lines = collect($products)->random(rand(1, 3))
                    ->map(fn ($p) => new SaleItemData($p->id, rand(1, 2)))->all();
                $method = rand(0, 2) ? PaymentMethod::CASH : PaymentMethod::TRANSFER;
                try {
                    $sales->create(new SaleData($date, $lines, $method), $user->id);
                } catch (StockFlowException $e) {
                    // sin stock suficiente: se omite esa venta
                }
            }
            if ($i % 5 === 0) {
                Expense::create(['date' => $date, 'category' => 'Insumos', 'description' => 'Empaques y etiquetas', 'amount' => 35000, 'payment_method' => PaymentMethod::CASH, 'user_id' => $user->id]);
            }
            $closings->calculate($date);
        }
        Expense::create(['date' => now()->startOfMonth()->toDateString(), 'category' => 'Arriendo', 'description' => 'Arriendo local', 'amount' => 600000, 'payment_method' => PaymentMethod::TRANSFER, 'user_id' => $user->id]);
    }
}
