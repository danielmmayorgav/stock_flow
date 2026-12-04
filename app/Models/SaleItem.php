<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'unit_cost', 'subtotal'];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'float',
        'unit_cost' => 'float',
        'subtotal' => 'float',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function totalCost(): float
    {
        return $this->quantity * $this->unit_cost;
    }

    public function profit(): float
    {
        return $this->subtotal - $this->totalCost();
    }
}
