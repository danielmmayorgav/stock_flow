<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonthlyReport;
use App\Services\Reports\MonthlyReportService;

class ReportController extends Controller
{
    public function __construct(private MonthlyReportService $reports)
    {
    }

    public function index()
    {
        return MonthlyReport::orderByDesc('year')->orderByDesc('month')->get()->makeHidden('data');
    }

    public function show(int $year, int $month)
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        return response()->json($this->reports->findOrGenerate($year, $month));
    }

    public function regenerate(int $year, int $month)
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        return response()->json($this->reports->generate($year, $month));
    }
}
