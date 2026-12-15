@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Suppliers</h1>
        <p class="text-body-secondary mb-0">Who delivers to the stockroom.</p>
    </div>
    @if (auth()->user()->hasRole('admin'))
        <a href="{{ route('suppliers.create') }}" class="btn btn-primary">+ Add supplier</a>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th>Address</th>
                <th class="text-end">Items supplied</th>
                @if (auth()->user()->hasRole('admin')) <th><span class="visually-hidden">Actions</span></th> @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td class="fw-semibold">{{ $supplier->name }}</td>
                    <td class="text-nowrap">{{ $supplier->phone ?? '—' }}</td>
                    <td class="text-body-secondary">{{ $supplier->address ?? '—' }}</td>
                    <td class="text-end">{{ $supplier->items_count }}</td>
                    @if (auth()->user()->hasRole('admin'))
                        <td class="text-end text-nowrap">
                            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @include('partials.delete-button', [
                                'action' => route('suppliers.destroy', $supplier),
                                'confirm' => "Delete supplier {$supplier->name}?",
                            ])
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-5">No suppliers yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $suppliers->links() }}</div>
@endsection
