<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const LOW_LIST_SIZE = 8;

    private const TOP_USED_SIZE = 5;

    private const TOP_USED_DAYS = 7;

    private const RECENT_SIZE = 6;

    // Ranges are half-open [start, tomorrow) so they work whether `date` is stored with or without a time.
    public function __invoke(): View
    {
        $monthStart = today()->startOfMonth();
        $tomorrow = today()->addDay();
        $usedSince = today()->subDays(self::TOP_USED_DAYS - 1);

        $monthIns = StockIn::where('date', '>=', $monthStart)->where('date', '<', $tomorrow);
        $usedWindow = fn ($query) => $query->where('date', '>=', $usedSince)->where('date', '<', $tomorrow);

        return view('dashboard', [
            'itemCount' => Item::count(),
            'lowCount' => Item::lowStock()->count(),
            'monthInCount' => (clone $monthIns)->count(),
            'monthInValue' => (float) (clone $monthIns)->sum(DB::raw('qty * unit_price')),
            'monthOutCount' => StockOut::where('date', '>=', $monthStart)->where('date', '<', $tomorrow)->count(),
            'lowItems' => Item::lowStock()
                ->orderByRaw('CASE WHEN min_stock > 0 THEN stock / min_stock ELSE 0 END')
                ->orderBy('name')
                ->limit(self::LOW_LIST_SIZE)
                ->get(),
            'topUsed' => Item::whereHas('stockOuts', $usedWindow)
                ->withSum(['stockOuts as used' => $usedWindow], 'qty')
                ->orderByDesc('used')
                ->limit(self::TOP_USED_SIZE)
                ->get(),
            'topUsedDays' => self::TOP_USED_DAYS,
            'recent' => $this->recentMovements(),
        ]);
    }

    /** Latest stock ins and outs merged into one feed. */
    private function recentMovements(): Collection
    {
        $ins = StockIn::with(['item', 'user'])->latest('id')->limit(self::RECENT_SIZE)->get();
        $outs = StockOut::with(['item', 'user'])->latest('id')->limit(self::RECENT_SIZE)->get();

        return $ins->concat($outs)->sortByDesc('created_at')->take(self::RECENT_SIZE)->values();
    }
}
