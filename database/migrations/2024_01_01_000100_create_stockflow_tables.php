<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Configuración general del emprendimiento (nombre, WhatsApp, dirección...)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku')->nullable()->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);              // precio de venta
            $table->decimal('cost', 12, 2)->default(0);   // costo unitario
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);     // alerta de stock bajo
            $table->string('image_path')->nullable();
            $table->boolean('active')->default(true);     // visible en la tienda pública
            $table->timestamps();
        });

        // Kardex: toda variación de stock queda registrada aquí
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->enum('type', ['entrada', 'salida', 'ajuste', 'venta', 'anulacion']);
            $table->integer('quantity');                  // con signo: + entra, - sale
            $table->integer('stock_after');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('reference')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['date', 'product_id']);
        });

        // Pedidos hechos desde la tienda pública
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->enum('delivery_type', ['domicilio', 'recoger']);
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total', 12, 2);
            $table->enum('status', ['pendiente', 'confirmado', 'entregado', 'cancelado'])->default('pendiente');
            $table->foreignId('sale_id')->nullable(); // FK añadida tras crear sales
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->enum('payment_method', ['efectivo', 'transferencia', 'tarjeta', 'otro'])->default('efectivo');
            $table->decimal('total', 12, 2);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->boolean('voided')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index('date');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('sale_id')->references('id')->on('sales')->nullOnDelete();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
        });

        // Egresos (gastos, compras de inventario, servicios, arriendo, etc.)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('category');
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['efectivo', 'transferencia', 'tarjeta', 'otro'])->default('efectivo');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });

        // Caja diaria: apertura, cálculo automático y arqueo
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('opening_cash', 12, 2)->default(0);
            $table->integer('sales_count')->default(0);
            $table->integer('items_sold')->default(0);
            $table->decimal('sales_total', 12, 2)->default(0);
            $table->decimal('sales_cash', 12, 2)->default(0);
            $table->decimal('sales_other', 12, 2)->default(0);
            $table->decimal('cost_of_goods', 12, 2)->default(0);
            $table->decimal('expenses_total', 12, 2)->default(0);
            $table->decimal('expenses_cash', 12, 2)->default(0);
            $table->decimal('expected_cash', 12, 2)->default(0);
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->nullable();
            $table->decimal('inventory_value', 14, 2)->default(0);
            $table->integer('low_stock_count')->default(0);
            $table->json('products')->nullable(); // detalle por producto
            $table->text('notes')->nullable();
            $table->boolean('closed')->default(false);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->integer('sales_count')->default(0);
            $table->integer('items_sold')->default(0);
            $table->decimal('sales_total', 14, 2)->default(0);
            $table->decimal('cost_of_goods', 14, 2)->default(0);
            $table->decimal('gross_profit', 14, 2)->default(0);
            $table->decimal('expenses_total', 14, 2)->default(0);
            $table->decimal('net_profit', 14, 2)->default(0);
            $table->json('data')->nullable(); // por día, por producto, egresos por categoría
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->unique(['year', 'month']);
        });
    }

    public function down()
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropForeign(['sale_id']));
        foreach (['monthly_reports', 'daily_closings', 'expenses', 'sale_items', 'sales', 'order_items',
                  'orders', 'inventory_movements', 'products', 'categories', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
