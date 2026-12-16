<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryMovementRequest;
use App\Models\InventoryMovement;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function movements(Request $request)
    {
        return InventoryMovement::with(['product:id,name', 'user:id,name'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->from, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->latest('id')
            ->paginate(50);
    }

    public function store(InventoryMovementRequest $request, InventoryService $inventory)
    {
        $movement = $inventory->register($request->toDto(), $request->user()->id);

        return response()->json($movement->load('product:id,name,stock'), 201);
    }
}
