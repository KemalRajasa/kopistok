@extends('layouts.app')

@section('title', $supplier->exists ? 'Edit supplier' : 'Add supplier')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('suppliers.index') }}" class="small text-decoration-none">&larr; Suppliers</a>
        <h1 class="h3 fw-bold mt-1 mb-3">{{ $supplier->exists ? 'Edit supplier' : 'Add supplier' }}</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" novalidate
                      action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
                    @csrf
                    @if ($supplier->exists) @method('PUT') @endif

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input id="name" name="name" type="text" maxlength="255" required autofocus
                               value="{{ old('name', $supplier->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone <span class="text-body-secondary">(optional)</span></label>
                        <input id="phone" name="phone" type="tel" maxlength="30"
                               value="{{ old('phone', $supplier->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label">Address <span class="text-body-secondary">(optional)</span></label>
                        <textarea id="address" name="address" rows="3" maxlength="1000"
                                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier->address) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button class="btn btn-primary">Save supplier</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
