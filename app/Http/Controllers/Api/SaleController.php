<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaleRequest;
use App\Models\Sale;
use App\Services\Sales\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    public function index(Request $request)
    {
        $from = $request->input('from', now()->toDateString());
        $to = $request->input('to', $from);

        $sales = Sale::with(['items', 'user:id,name'])->between($from, $to)->latest('id')->get();
        $valid = $sales->reject->isVoided();

        return [
            'sales' => $sales,
            'summary' => [
                'count' => $valid->count(),
                'total' => $valid->sum('total'),
                'items' => $valid->sum(fn (Sale $s) => $s->items->sum('quantity')),
                'by_method' => $valid->groupBy('payment_method')->map->sum('total'),
            ],
        ];
    }

    public function store(SaleRequest $request)
    {
        return response()->json($this->sales->create($request->toDto(), $request->user()->id), 201);
    }

    public function show(Sale $sale)
    {
        return $sale->load(['items', 'user:id,name', 'order']);
    }

    public function void(Request $request, Sale $sale)
    {
        return $this->sales->void($sale, $request->user()->id);
    }
}
