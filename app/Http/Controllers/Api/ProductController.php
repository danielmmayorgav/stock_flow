<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\Products\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductService $products)
    {
    }

    public function index(Request $request)
    {
        return Product::with('category:id,name')
            ->search($request->q)
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->status === 'active', fn ($q) => $q->active())
            ->when($request->status === 'inactive', fn ($q) => $q->where('active', false))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->orderBy('name')
            ->get();
    }

    public function show(Product $product)
    {
        return $product->load('category:id,name');
    }

    public function store(ProductRequest $request)
    {
        $product = $this->products->create(
            $request->productAttributes(),
            $request->initialStock(),
            $request->imageFile(),
            $request->user()->id
        );

        return response()->json($product, 201);
    }

    /** POST (multipart) para poder enviar la imagen. */
    public function update(ProductRequest $request, Product $product)
    {
        return $this->products->update($product, $request->productAttributes(), $request->imageFile(), $request->wantsImageRemoved());
    }

    public function toggle(Product $product)
    {
        $product->update(['active' => ! $product->active]);

        return $product;
    }

    public function destroy(Product $product)
    {
        if ($this->products->delete($product)) {
            return response()->noContent();
        }

        return response()->json(['message' => 'El producto tiene ventas registradas; se desactivó en lugar de eliminarse.']);
    }
}
