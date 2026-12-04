<?php

namespace App\Models;

use App\Models\Concerns\HasDateRange;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasDateRange;

    public const PURCHASE_CATEGORY = 'Compra de inventario';

    public const CATEGORIES = [
        self::PURCHASE_CATEGORY, 'Arriendo', 'Servicios públicos', 'Nómina',
        'Transporte / domicilios', 'Publicidad', 'Insumos', 'Impuestos', 'Otros',
    ];

    protected $fillable = ['date', 'category', 'description', 'amount', 'payment_method', 'user_id'];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'amount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
