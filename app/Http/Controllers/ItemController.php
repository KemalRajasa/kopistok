<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    /** Also the stock monitor: ?q= code/name search, ?category= filter, ?low=1 for items at or below minimum. */
    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $categoryId = $request->integer('category');

        $items = Item::with(['category', 'supplier'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
            ))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($request->boolean('low'), fn ($query) => $query->lowStock())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'lowCount' => Item::lowStock()->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Item);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = Item::create($request->validated());

        return redirect()->route('items.index')->with('status', "Item {$item->name} added. Record a stock in to add its first stock.");
    }

    public function edit(Item $item): View
    {
        return $this->form($item);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $item->update($request->validated());

        return redirect()->route('items.index')->with('status', "Item {$item->name} updated.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->hasMovements()) {
            return back()->with('error', "Item {$item->name} has stock history and can't be deleted.");
        }

        $item->delete();

        return redirect()->route('items.index')->with('status', "Item {$item->name} deleted.");
    }

    private function form(Item $item): View
    {
        return view('items.form', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'unitLocked' => $item->exists && $item->hasMovements(),
        ]);
    }
}
