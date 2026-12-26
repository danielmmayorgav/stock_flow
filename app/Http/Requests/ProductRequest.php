<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => 'required|string|max:150',
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
            'image' => 'nullable|image|max:4096',
            'remove_image' => 'nullable|boolean',
        ];
    }

    /** Atributos del modelo. El stock nunca se asigna directo: va por movimientos de inventario. */
    public function productAttributes(): array
    {
        $data = $this->safe()->only(['name', 'sku', 'category_id', 'description', 'price']);
        $data['cost'] = $this->input('cost') ?? 0;
        $data['min_stock'] = $this->input('min_stock') ?? 0;
        $data['active'] = $this->has('active') ? $this->boolean('active') : true;

        return $data;
    }

    public function initialStock(): int
    {
        return (int) $this->input('stock', 0);
    }

    public function imageFile(): ?UploadedFile
    {
        return $this->file('image');
    }

    public function wantsImageRemoved(): bool
    {
        return $this->boolean('remove_image');
    }
}
