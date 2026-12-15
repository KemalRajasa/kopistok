<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Per-item stock summary for a period, worked backwards from the current stock:
 *   closing = stock − in_after + out_after
 *   opening = closing − in_period + out_period
 */
class StockReport
{
    /** @return Collection<int, object{item: Item, opening: float, in: float, out: float, closing: float, value: float}> */
    public function summary(CarbonInterface $from, CarbonInterface $to): Collection
    {
        // Half-open [start, end) so it works whether `date` is stored with or without a time.
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->addDay()->startOfDay();

        $inPeriod = $this->totals(StockIn::class, 'qty', $start, $end);
        $outPeriod = $this->totals(StockOut::class, 'qty', $start, $end);
        $valuePeriod = $this->totals(StockIn::class, 'qty * unit_price', $start, $end);
        $inAfter = $this->totals(StockIn::class, 'qty', $end);
        $outAfter = $this->totals(StockOut::class, 'qty', $end);

        return Item::query()
            ->select('items.*')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->orderBy('categories.name')->orderBy('items.name')
            ->with('category')
            ->get()
            ->map(function (Item $item) use ($inPeriod, $outPeriod, $valuePeriod, $inAfter, $outAfter) {
                $in = (float) ($inPeriod[$item->id] ?? 0);
                $out = (float) ($outPeriod[$item->id] ?? 0);
                $closing = (float) $item->stock - (float) ($inAfter[$item->id] ?? 0) + (float) ($outAfter[$item->id] ?? 0);

                return (object) [
                    'item' => $item,
                    'opening' => round($closing - $in + $out, 2),
                    'in' => round($in, 2),
                    'out' => round($out, 2),
                    'closing' => round($closing, 2),
                    'value' => round((float) ($valuePeriod[$item->id] ?? 0), 2),
                ];
            });
    }

    /**
     * SUM($expression) per item_id for movements dated in [$from, $before).
     * $expression is always a constant from this class, never user input.
     *
     * @param  class-string<StockIn|StockOut>  $model
     */
    private function totals(string $model, string $expression, CarbonInterface $from, ?CarbonInterface $before = null): Collection
    {
        return $model::query()
            ->where('date', '>=', $from)
            ->when($before, fn ($query) => $query->where('date', '<', $before))
            ->groupBy('item_id')
            ->selectRaw("item_id, SUM({$expression}) as total")
            ->pluck('total', 'item_id');
    }
}
