@extends('layouts.app')

@section('title', 'Record stock out')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('stock-outs.index') }}" class="small text-decoration-none">&larr; Stock Out</a>
        <h1 class="h3 fw-bold mt-1 mb-3">Record stock out</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('stock-outs.store') }}" novalidate>
                    @csrf
                    @include('partials.stock-item-select')

                    <div class="mb-3">
                        <label for="qty" class="form-label">Quantity</label>
                        <input id="qty" name="qty" type="number" step="0.01" min="0.01" required value="{{ old('qty') }}"
                               class="form-control @error('qty') is-invalid @enderror">
                        @error('qty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    @include('partials.stock-date-note')

                    <button class="btn btn-primary">Save stock out</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
