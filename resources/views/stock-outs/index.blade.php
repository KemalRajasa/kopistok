@extends('layouts.app')

@section('title', 'Stock Out')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Stock Out</h1>
        <p class="text-body-secondary mb-0">Ingredients taken from the stockroom to the bar.</p>
    </div>
    @if (auth()->user()->hasRole('admin', 'staff'))
        <a href="{{ route('stock-outs.create') }}" class="btn btn-primary">+ Record stock out</a>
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
                <th>Recorded by</th>
                <th>Note</th>
                @if (auth()->user()->hasRole('admin')) <th><span class="visually-hidden">Actions</span></th> @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($stockOuts as $out)
                <tr>
                    <td class="text-nowrap">{{ $out->date->format('d M Y') }}</td>
                    <td><span class="text-body-secondary small">{{ $out->item->code }}</span> {{ $out->item->name }}</td>
                    <td class="text-end text-nowrap qty-out">&minus;{{ $out->qty }} {{ $out->item->unit }}</td>
                    <td>{{ $out->user->name }}</td>
                    <td class="text-body-secondary">{{ $out->note }}</td>
                    @if (auth()->user()->hasRole('admin'))
                        <td class="text-end">
                            <form method="POST" action="{{ route('stock-outs.destroy', $out) }}"
                                  onsubmit="return confirm('Delete this stock out? {{ $out->qty }} will be put back into stock.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-5">No stock out recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $stockOuts->links() }}</div>
@endsection
