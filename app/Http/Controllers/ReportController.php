<?php

namespace App\Http\Controllers;

use App\Services\StockReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const MAX_PERIOD_DAYS = 366;

    /** ?from=&to= (both or neither); defaults to this month so far. */
    public function stock(Request $request, StockReport $report): View
    {
        $request->validate([
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : today();

        if ($from->diffInDays($to) > self::MAX_PERIOD_DAYS) {
            throw ValidationException::withMessages(['to' => 'The period can be at most one year long.']);
        }

        $rows = $report->summary($from, $to);

        return view('reports.stock', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totalValue' => $rows->sum('value'),
            'presets' => [
                'This month' => [today()->startOfMonth(), today()],
                'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
                'Last 30 days' => [today()->subDays(29), today()],
            ],
        ]);
    }
}
