@extends('layouts.app')

@section('title', 'Stock report')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Stock report</h1>
        <p class="text-body-secondary mb-0">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
    </div>
    <button type="button" class="btn btn-outline-primary no-print" onclick="window.print()">Print / save as PDF</button>
</div>

<form method="GET" action="{{ route('reports.stock') }}" class="card mb-3 no-print" novalidate>
    <div class="card-body row g-2 align-items-end">
        <div class="col-sm-4 col-lg-3">
            <label for="from" class="form-label small mb-1">From</label>
            <input id="from" name="from" type="date" max="{{ today()->toDateString() }}" value="{{ old('from', $from->toDateString()) }}"
                   class="form-control @error('from') is-invalid @enderror">
            @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="to" class="form-label small mb-1">To</label>
            <input id="to" name="to" type="date" max="{{ today()->toDateString() }}" value="{{ old('to', $to->toDateString()) }}"
                   class="form-control @error('to') is-invalid @enderror">
            @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-auto">
            <button class="btn btn-primary">Show</button>
        </div>
        <div class="col-auto ms-lg-auto">
            @foreach ($presets as $label => [$presetFrom, $presetTo])
                <a href="{{ route('reports.stock', ['from' => $presetFrom->toDateString(), 'to' => $presetTo->toDateString()]) }}"
                   class="btn btn-sm btn-link">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
            <tr>
                <th>Code</th>
                <th>Item</th>
                <th class="text-end">Opening</th>
                <th class="text-end">In</th>
                <th class="text-end">Out</th>
                <th class="text-end">Closing</th>
                <th>Unit</th>
                <th class="text-end">Purchases (Rp)</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows->groupBy(fn ($row) => $row->item->category->name) as $category => $categoryRows)
                <tr class="table-light">
                    <th colspan="8" scope="colgroup" class="small text-uppercase">{{ $category }}</th>
                </tr>
                @foreach ($categoryRows as $row)
                    <tr>
                        <td class="text-body-secondary small text-nowrap">{{ $row->item->code }}</td>
                        <td>{{ $row->item->name }}</td>
                        <td class="text-end">{{ number_format($row->opening, 2) }}</td>
                        <td class="text-end {{ $row->in > 0 ? '' : 'text-body-secondary' }}">{{ number_format($row->in, 2) }}</td>
                        <td class="text-end {{ $row->out > 0 ? '' : 'text-body-secondary' }}">{{ number_format($row->out, 2) }}</td>
                        <td class="text-end fw-semibold">{{ number_format($row->closing, 2) }}</td>
                        <td>{{ $row->item->unit }}</td>
                        <td class="text-end">{{ number_format($row->value, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="8" class="text-center text-body-secondary py-5">No items yet.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                <tr>
                    <th colspan="7" class="text-end">Total purchases</th>
                    <th class="text-end">Rp {{ number_format($totalValue, 0, ',', '.') }}</th>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-body-secondary small mt-3">
    Quantities are per item in its own unit, so they are not totalled across items.
    Generated {{ now()->format('d M Y H:i') }} by {{ auth()->user()->name }}.
</p>
@endsection
