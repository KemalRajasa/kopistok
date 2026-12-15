@extends('layouts.app')

@section('title', 'Stock In')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Stock In</h1>
        <p class="text-body-secondary mb-0">Deliveries received from suppliers.</p>
    </div>
    @if (auth()->user()->hasRole('admin', 'staff'))
        <a href="{{ route('stock-ins.create') }}" class="btn btn-primary">+ Record stock in</a>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Date</th>
                <th>Item</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Unit price (Rp)</th>
                <th>Supplier</th>
                <th>Recorded by</th>
                <th>Note</th>
                @if (auth()->user()->hasRole('admin')) <th><span class="visually-hidden">Actions</span></th> @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($stockIns as $in)
                <tr>
                    <td class="text-nowrap">{{ $in->date->format('d M Y') }}</td>
                    <td><span class="text-body-secondary small">{{ $in->item->code }}</span> {{ $in->item->name }}</td>
                    <td class="text-end text-nowrap qty-in">+{{ $in->qty }} {{ $in->item->unit }}</td>
                    <td class="text-end">{{ number_format((float) $in->unit_price, 2, ',', '.') }}</td>
                    <td>{{ $in->supplier->name }}</td>
                    <td>{{ $in->user->name }}</td>
                    <td class="text-body-secondary">{{ $in->note }}</td>
                    @if (auth()->user()->hasRole('admin'))
                        <td class="text-end">
                            <form method="POST" action="{{ route('stock-ins.destroy', $in) }}"
                                  onsubmit="return confirm('Delete this stock in? The item stock will be reduced by {{ $in->qty }}.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-body-secondary py-5">No stock in recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $stockIns->links() }}</div>
@endsection
