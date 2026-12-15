@extends('layouts.app')

@section('title', $item->exists ? 'Edit item' : 'Add item')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('items.index') }}" class="small text-decoration-none">&larr; Items</a>
        <h1 class="h3 fw-bold mt-1 mb-3">{{ $item->exists ? 'Edit item' : 'Add item' }}</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" novalidate
                      action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}">
                    @csrf
                    @if ($item->exists) @method('PUT') @endif

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="code" class="form-label">Code</label>
                            <input id="code" name="code" type="text" maxlength="30" required autofocus placeholder="BNS-001"
                                   value="{{ old('code', $item->code) }}"
                                   class="form-control @error('code') is-invalid @enderror">
                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-8">
                            <label for="name" class="form-label">Name</label>
                            <input id="name" name="name" type="text" maxlength="255" required
                                   value="{{ old('name', $item->name) }}"
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="category_id" class="form-label">Category</label>
                            <select id="category_id" name="category_id" required
                                    class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">Choose category…</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="supplier_id" class="form-label">Default supplier <span class="text-body-secondary">(optional)</span></label>
                            <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                                <option value="">None</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', $item->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label for="unit" class="form-label">Unit</label>
                            @if ($unitLocked)
                                {{-- Disabled selects don't submit, so send the current unit as a hidden field. --}}
                                <input type="hidden" name="unit" value="{{ $item->unit }}">
                            @endif
                            <select id="unit" @unless ($unitLocked) name="unit" @endunless required @disabled($unitLocked)
                                    aria-describedby="unit-help"
                                    class="form-select @error('unit') is-invalid @enderror">
                                <option value="">Choose unit…</option>
                                @foreach (\App\Models\Item::UNITS as $unit)
                                    <option value="{{ $unit }}" @selected(old('unit', $item->unit) === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                            @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($unitLocked)
                                <div id="unit-help" class="form-text">Locked: this item already has stock history.</div>
                            @endif
                        </div>
                        <div class="col-sm-6">
                            <label for="min_stock" class="form-label">Minimum stock</label>
                            <input id="min_stock" name="min_stock" type="number" step="0.01" min="0" required
                                   aria-describedby="min-help"
                                   value="{{ old('min_stock', $item->min_stock ?? '0') }}"
                                   class="form-control @error('min_stock') is-invalid @enderror">
                            @error('min_stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div id="min-help" class="form-text">Flagged as low stock at or below this amount.</div>
                        </div>
                    </div>

                    @if ($item->exists)
                        <p class="text-body-secondary small">Current stock: <strong>{{ $item->stock }} {{ $item->unit }}</strong>. Change it with a stock in or stock out.</p>
                    @endif

                    <button class="btn btn-primary">Save item</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
