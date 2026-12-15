@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Dashboard</h1>
        <p class="text-body-secondary mb-0">{{ now()->format('l, d F Y') }}</p>
    </div>
    @if (auth()->user()->hasRole('admin', 'staff'))
        <div class="d-flex gap-2">
            <a href="{{ route('stock-ins.create') }}" class="btn btn-primary">+ Stock in</a>
            <a href="{{ route('stock-outs.create') }}" class="btn btn-outline-primary">&minus; Stock out</a>
        </div>
    @endif
</div>

{{-- KPI row: the low-stock count leads, because it is the one that asks for action. --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <a href="{{ route('items.index', ['low' => 1]) }}" class="card h-100 text-decoration-none kpi kpi-lead">
            <div class="card-body">
                <div class="kpi-label">Running low</div>
                <div class="kpi-hero">{{ $lowCount }}</div>
                <div class="small">of {{ $itemCount }} items at or below minimum &rarr;</div>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card h-100 kpi">
            <div class="card-body">
                <div class="kpi-label">Spent on stock this month</div>
                <div class="kpi-value">Rp {{ number_format($monthInValue, 0, ',', '.') }}</div>
                <div class="small text-body-secondary">across {{ $monthInCount }} deliveries</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <a href="{{ route('stock-ins.index') }}" class="card h-100 text-decoration-none kpi">
            <div class="card-body">
                <div class="kpi-label">Stock in this month</div>
                <div class="kpi-value">{{ $monthInCount }}</div>
                <div class="small text-body-secondary">records</div>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3">
        <a href="{{ route('stock-outs.index') }}" class="card h-100 text-decoration-none kpi">
            <div class="card-body">
                <div class="kpi-label">Stock out this month</div>
                <div class="kpi-value">{{ $monthOutCount }}</div>
                <div class="small text-body-secondary">records</div>
            </div>
        </a>
    </div>
</div>

<div class="row g-4">
    <section class="col-lg-7" aria-labelledby="low-heading">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <h2 id="low-heading" class="h5 fw-bold mb-0">Running low</h2>
                    @if ($lowCount > $lowItems->count())
                        <a href="{{ route('items.index', ['low' => 1]) }}" class="small">See all {{ $lowCount }}</a>
                    @endif
                </div>

                @forelse ($lowItems as $item)
                    @php
                        $min = (float) $item->min_stock;
                        $percent = $min > 0 ? min(100, round((float) $item->stock / $min * 100)) : 0;
                        $isOut = (float) $item->stock == 0;
                    @endphp
                    <div class="meter-row">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <span class="fw-semibold">{{ $item->name }}</span>
                                <span class="badge {{ $isOut ? 'text-bg-danger' : 'text-bg-warning' }} ms-1">{{ $isOut ? 'Out' : 'Low' }}</span>
                            </div>
                            <div class="text-nowrap small">
                                <strong>{{ $item->stock }}</strong> / {{ $item->min_stock }} {{ $item->unit }}
                                @if (auth()->user()->hasRole('admin', 'staff'))
                                    <a href="{{ route('stock-ins.create', ['item_id' => $item->id]) }}" class="ms-2">Restock</a>
                                @endif
                            </div>
                        </div>
                        <div class="progress meter mt-1" role="progressbar"
                             aria-label="{{ $item->name }}: {{ $percent }}% of minimum stock"
                             aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0 py-4 text-center">Nothing is running low. Every item is above its minimum.</p>
                @endforelse
            </div>
        </div>
    </section>

    <div class="col-lg-5 d-flex flex-column gap-4">
        <section class="card" aria-labelledby="used-heading">
            <div class="card-body">
                <h2 id="used-heading" class="h5 fw-bold mb-3">Most used, last {{ $topUsedDays }} days</h2>
                @if ($topUsed->isEmpty())
                    <p class="text-body-secondary mb-0">No stock out in the last {{ $topUsedDays }} days.</p>
                @else
                    <ol class="list-unstyled mb-0">
                        @foreach ($topUsed as $item)
                            <li class="d-flex justify-content-between py-1 @unless ($loop->last) border-bottom @endunless">
                                <span><span class="text-body-secondary me-2">{{ $loop->iteration }}</span>{{ $item->name }}</span>
                                <span class="fw-semibold text-nowrap">{{ number_format((float) $item->used, 2) }} {{ $item->unit }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>

        <section class="card" aria-labelledby="recent-heading">
            <div class="card-body">
                <h2 id="recent-heading" class="h5 fw-bold mb-3">Recent activity</h2>
                @forelse ($recent as $movement)
                    @php($isIn = $movement instanceof \App\Models\StockIn)
                    <div class="d-flex gap-2 py-1 @unless ($loop->last) border-bottom @endunless">
                        <span class="badge {{ $isIn ? 'text-bg-success' : 'text-bg-secondary' }} align-self-start mt-1">{{ $isIn ? 'In' : 'Out' }}</span>
                        <div class="small">
                            <span class="{{ $isIn ? 'qty-in' : 'qty-out' }}">{{ $isIn ? '+' : '−' }}{{ $movement->qty }} {{ $movement->item->unit }}</span>
                            {{ $movement->item->name }}
                            <div class="text-body-secondary">{{ $movement->user->name }} · {{ $movement->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0">No stock movements yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
