<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::withCount('items')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} added.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} updated.");
    }

    /** Items that only use this as their default supplier are kept (supplier_id becomes null). */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->stockIns()->exists()) {
            return back()->with('error', "Supplier {$supplier->name} has purchase history and can't be deleted.");
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} deleted.");
    }
}
