<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'date', 'type', 'quantity',
        'stock_after', 'unit_cost', 'reference', 'notes',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'quantity' => 'integer',
        'stock_after' => 'integer',
        'unit_cost' => 'float',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
