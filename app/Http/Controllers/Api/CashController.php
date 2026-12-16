<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CashRequest;
use App\Models\DailyClosing;
use App\Models\Expense;
use App\Models\Sale;
use App\Services\Reports\DailyClosingService;
use Illuminate\Http\Request;

/** Caja diaria: cálculo automático del día + arqueo. */
class CashController extends Controller
{
    public function __construct(private DailyClosingService $closings)
    {
    }

    public function history(Request $request)
    {
        return DailyClosing::query()
            ->when($request->from, fn ($q, $d) => $q->where('date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->where('date', '<=', $d))
            ->orderByDesc('date')
            ->limit(62)
            ->get()
            ->makeHidden('products');
    }

    public function show(string $date)
    {
        return [
            'closing' => $this->closings->calculate($date),
            'sales' => Sale::with('items')->onDate($date)->latest('id')->get(),
            'expenses' => Expense::onDate($date)->latest('id')->get(),
        ];
    }

    public function update(CashRequest $request, string $date)
    {
        return response()->json($this->closings->setOpeningCash($date, $request->openingCash(), $request->notes()));
    }

    public function close(CashRequest $request, string $date)
    {
        return response()->json($this->closings->close($date, $request->countedCash(), $request->openingCash(), $request->notes()));
    }

    public function reopen(string $date)
    {
        return response()->json($this->closings->reopen($date));
    }
}
