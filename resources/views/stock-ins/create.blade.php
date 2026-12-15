@extends('layouts.app')

@section('title', 'Record stock in')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('stock-ins.index') }}" class="small text-decoration-none">&larr; Stock In</a>
        <h1 class="h3 fw-bold mt-1 mb-3">Record stock in</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('stock-ins.store') }}" novalidate>
                    @csrf
                    @include('partials.stock-item-select')

                    <div class="mb-3">
                        <label for="supplier_id" class="form-label">Supplier</label>
                        <select id="supplier_id" name="supplier_id" required
                                class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="">Choose supplier…</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="qty" class="form-label">Quantity</label>
                            <input id="qty" name="qty" type="number" step="0.01" min="0.01" required value="{{ old('qty') }}"
                                   class="form-control @error('qty') is-invalid @enderror">
                            @error('qty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="unit_price" class="form-label">Unit price (Rp)</label>
                            <input id="unit_price" name="unit_price" type="number" step="0.01" min="0" required value="{{ old('unit_price') }}"
                                   class="form-control @error('unit_price') is-invalid @enderror">
                            @error('unit_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @include('partials.stock-date-note')

                    <button class="btn btn-primary">Save stock in</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
