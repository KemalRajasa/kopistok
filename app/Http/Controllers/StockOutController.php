<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockOutRequest;
use App\Models\Item;
use App\Models\StockOut;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockOutController extends Controller
{
    public function index(): View
    {
        return view('stock-outs.index', [
            'stockOuts' => StockOut::with(['item', 'user'])
                ->latest('date')->latest('id')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('stock-outs.create', [
            'items' => Item::orderBy('name')->get(),
        ]);
    }

    public function store(StoreStockOutRequest $request, StockService $stock): RedirectResponse
    {
        $stockOut = $stock->recordOut($request->user(), $request->validated());

        return redirect()->route('stock-outs.index')
            ->with('status', "Took out {$stockOut->qty} {$stockOut->item->unit} of {$stockOut->item->name}.");
    }

    public function destroy(StockOut $stockOut, StockService $stock): RedirectResponse
    {
        $stock->deleteOut($stockOut);

        return redirect()->route('stock-outs.index')
            ->with('status', 'Stock out deleted and stock level restored.');
    }
}
