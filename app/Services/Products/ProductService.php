<?php

namespace App\Services\Products;

use App\Contracts\ImageStorage;
use App\Enums\MovementType;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProductService
{
    private const IMAGE_FOLDER = 'products';

    public function __construct(
        private ImageStorage $images,
        private InventoryService $inventory,
    ) {
    }

    public function create(array $attributes, int $initialStock = 0, ?UploadedFile $image = null, ?int $userId = null): Product
    {
        $imagePath = $image ? $this->images->store($image, self::IMAGE_FOLDER) : null;

        try {
            return DB::transaction(function () use ($attributes, $initialStock, $imagePath, $userId) {
                $product = Product::create($attributes + ['stock' => 0, 'image_path' => $imagePath]);

                // El stock inicial entra como movimiento para que el kardex cuadre desde el principio
                if ($initialStock > 0) {
                    $this->inventory->move($product, MovementType::IN, $initialStock, now()->toDateString(), $userId, 'Stock inicial');
                }

                return $product->fresh('category');
            });
        } catch (\Throwable $e) {
            $this->images->delete($imagePath); // no dejar fotos huérfanas si falla la base de datos
            throw $e;
        }
    }

    public function update(Product $product, array $attributes, ?UploadedFile $image = null, bool $removeImage = false): Product
    {
        if ($image) {
            $this->images->delete($product->image_path);
            $attributes['image_path'] = $this->images->store($image, self::IMAGE_FOLDER);
        } elseif ($removeImage) {
            $this->images->delete($product->image_path);
            $attributes['image_path'] = null;
        }

        $product->update($attributes);

        return $product->fresh('category');
    }

    /**
     * Elimina el producto o, si ya tiene ventas, solo lo desactiva para conservar el historial.
     *
     * @return bool true si se eliminó, false si se desactivó
     */
    public function delete(Product $product): bool
    {
        if ($product->hasSales()) {
            $product->update(['active' => false]);

            return false;
        }
        $this->images->delete($product->image_path);
        $product->delete();

        return true;
    }
}
