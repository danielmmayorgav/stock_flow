<?php

namespace App\Models;

use App\Contracts\ImageStorage;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'sku', 'name', 'description', 'price', 'cost',
        'stock', 'min_stock', 'image_path', 'active',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'price' => 'float',
        'cost' => 'float',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'active' => 'boolean',
    ];

    protected $appends = ['image_url', 'low_stock'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function movements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    // ---- Reglas de negocio ----

    public function hasStock(int $quantity): bool
    {
        return $quantity <= $this->stock;
    }

    /** ¿Se puede aplicar esta variación (con signo) sin dejar el stock en negativo? */
    public function canApply(int $signedQuantity): bool
    {
        return $this->stock + $signedQuantity >= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    public function isAvailable(): bool
    {
        return $this->active && $this->stock > 0;
    }

    public function hasSales(): bool
    {
        return $this->movements()->where('type', MovementType::SALE)->exists();
    }

    public function inventoryValue(): float
    {
        return $this->stock * $this->cost;
    }

    // ---- Atributos calculados ----

    public function getImageUrlAttribute(): ?string
    {
        return app(ImageStorage::class)->url($this->image_path);
    }

    public function getLowStockAttribute(): bool
    {
        return $this->isLowStock();
    }

    // ---- Scopes ----

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where(fn ($w) => $w
            ->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")));
    }
}
