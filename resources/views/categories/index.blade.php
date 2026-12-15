@extends('layouts.app')

@section('title', 'Categories')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Categories</h1>
        <p class="text-body-secondary mb-0">How ingredients are grouped.</p>
    </div>
    @if (auth()->user()->hasRole('admin'))
        <a href="{{ route('categories.create') }}" class="btn btn-primary">+ Add category</a>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Name</th>
                <th class="text-end">Items</th>
                @if (auth()->user()->hasRole('admin')) <th><span class="visually-hidden">Actions</span></th> @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($categories as $category)
                <tr>
                    <td class="fw-semibold">{{ $category->name }}</td>
                    <td class="text-end">
                        <a href="{{ route('items.index', ['category' => $category->id]) }}">{{ $category->items_count }}</a>
                    </td>
                    @if (auth()->user()->hasRole('admin'))
                        <td class="text-end text-nowrap">
                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @include('partials.delete-button', [
                                'action' => route('categories.destroy', $category),
                                'confirm' => "Delete category {$category->name}?",
                            ])
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-body-secondary py-5">No categories yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $categories->links() }}</div>
@endsection
