<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockInRequest;
use App\Models\Item;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function index(): View
    {
        return view('stock-ins.index', [
            'stockIns' => StockIn::with(['item', 'user', 'supplier'])
                ->latest('date')->latest('id')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('stock-ins.create', [
            'items' => Item::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(StoreStockInRequest $request, StockService $stock): RedirectResponse
    {
        $stockIn = $stock->recordIn($request->user(), $request->validated());

        return redirect()->route('stock-ins.index')
            ->with('status', "Added {$stockIn->qty} {$stockIn->item->unit} of {$stockIn->item->name}.");
    }

    public function destroy(StockIn $stockIn, StockService $stock): RedirectResponse
    {
        $stock->deleteIn($stockIn);

        return redirect()->route('stock-ins.index')
            ->with('status', 'Stock in deleted and stock level corrected.');
    }
}
