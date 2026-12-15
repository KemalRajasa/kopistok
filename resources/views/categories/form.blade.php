@extends('layouts.app')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <a href="{{ route('categories.index') }}" class="small text-decoration-none">&larr; Categories</a>
        <h1 class="h3 fw-bold mt-1 mb-3">{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" novalidate
                      action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
                    @csrf
                    @if ($category->exists) @method('PUT') @endif

                    <div class="mb-4">
                        <label for="name" class="form-label">Name</label>
                        <input id="name" name="name" type="text" maxlength="50" required autofocus
                               value="{{ old('name', $category->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button class="btn btn-primary">Save category</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
