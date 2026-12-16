<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\PublicProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Orders\OrderService;
use Illuminate\Support\Arr;

/** Tienda pública (sin autenticación). */
class PublicController extends Controller
{
    public function settings()
    {
        return Arr::only(Setting::allValues(), [
            'business_name', 'business_address', 'business_hours', 'currency', 'delivery_note',
        ]);
    }

    public function products()
    {
        return [
            'products' => PublicProductResource::collection(
                Product::active()->with('category:id,name')->orderBy('name')->get()
            ),
            'categories' => Category::whereHas('products', fn ($q) => $q->active())->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function placeOrder(PlaceOrderRequest $request, OrderService $orders)
    {
        $result = $orders->place($request->toDto());

        return response()->json([
            'order' => $result['order'],
            'whatsapp_url' => $result['redirect_url'],
        ], 201);
    }
}
