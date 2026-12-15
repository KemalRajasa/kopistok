@extends('layouts.app')

@section('title', 'Items')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Items</h1>
        <p class="text-body-secondary mb-0">Everything in the stockroom and how much is left.</p>
    </div>
    @if (auth()->user()->hasRole('admin'))
        <a href="{{ route('items.create') }}" class="btn btn-primary">+ Add item</a>
    @endif
</div>

<form method="GET" action="{{ route('items.index') }}" class="row g-2 align-items-center mb-3" role="search">
    <div class="col-sm-5 col-lg-4">
        <label for="q" class="visually-hidden">Search items</label>
        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search code or name…" class="form-control">
    </div>
    <div class="col-sm-4 col-lg-3">
        <label for="category" class="visually-hidden">Category</label>
        <select id="category" name="category" class="form-select" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto form-check ms-2">
        <input id="low" name="low" type="checkbox" value="1" class="form-check-input" @checked(request()->boolean('low'))
               onchange="this.form.submit()">
        <label for="low" class="form-check-label">
            Low stock only <span class="badge rounded-pill {{ $lowCount ? 'text-bg-danger' : 'text-bg-secondary' }}">{{ $lowCount }}</span>
        </label>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filter</button>
        @if (request()->hasAny(['q', 'category', 'low']))
            <a href="{{ route('items.index') }}" class="btn btn-link">Clear</a>
        @endif
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Category</th>
                <th>Default supplier</th>
                <th class="text-end">In stock</th>
                <th class="text-end">Minimum</th>
                @if (auth()->user()->hasRole('admin')) <th><span class="visually-hidden">Actions</span></th> @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                @php($isLow = (float) $item->stock <= (float) $item->min_stock)
                <tr @class(['table-danger' => $isLow])>
                    <td class="text-body-secondary small text-nowrap">{{ $item->code }}</td>
                    <td class="fw-semibold">{{ $item->name }}</td>
                    <td>{{ $item->category->name }}</td>
                    <td>{{ $item->supplier?->name ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <span class="fw-semibold">{{ $item->stock }}</span> {{ $item->unit }}
                        @if ((float) $item->stock == 0)
                            <span class="badge text-bg-danger ms-1">Out</span>
                        @elseif ($isLow)
                            <span class="badge text-bg-warning ms-1">Low</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap text-body-secondary">{{ $item->min_stock }} {{ $item->unit }}</td>
                    @if (auth()->user()->hasRole('admin'))
                        <td class="text-end text-nowrap">
                            <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @include('partials.delete-button', [
                                'action' => route('items.destroy', $item),
                                'confirm' => "Delete item {$item->name}?",
                            ])
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-body-secondary py-5">No items match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $items->links() }}</div>
@endsection
