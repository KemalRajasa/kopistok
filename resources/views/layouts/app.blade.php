<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · KopiStok</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        :root {
            --ks-espresso: #3b2418;
            --ks-crema: #c8873a;
            --ks-milk: #f7f1e8;
            --bs-body-bg: var(--ks-milk);
            --bs-primary: var(--ks-espresso);
            --bs-primary-rgb: 59, 36, 24;
            --bs-link-color: var(--ks-espresso);
            --bs-link-color-rgb: 59, 36, 24;
            --bs-link-hover-color: var(--ks-crema);
            --bs-link-hover-color-rgb: 200, 135, 58;
        }
        .navbar { background: var(--ks-espresso); }
        .navbar-brand span { color: var(--ks-crema); }
        .btn-primary {
            --bs-btn-bg: var(--ks-espresso); --bs-btn-border-color: var(--ks-espresso);
            --bs-btn-hover-bg: #5a3826; --bs-btn-hover-border-color: #5a3826;
            --bs-btn-active-bg: #2a190f; --bs-btn-focus-shadow-rgb: 200, 135, 58;
        }
        .btn-outline-primary {
            --bs-btn-color: var(--ks-espresso); --bs-btn-border-color: var(--ks-espresso);
            --bs-btn-hover-bg: var(--ks-espresso); --bs-btn-hover-border-color: var(--ks-espresso); --bs-btn-hover-color: var(--ks-milk);
            --bs-btn-active-bg: #2a190f; --bs-btn-active-border-color: #2a190f; --bs-btn-focus-shadow-rgb: 200, 135, 58;
        }
        .form-check-input:checked { background-color: var(--ks-espresso); border-color: var(--ks-espresso); }
        .form-control:focus, .form-select:focus, .form-check-input:focus {
            border-color: var(--ks-crema); box-shadow: 0 0 0 .25rem rgba(200, 135, 58, .25);
        }
        .form-switch .form-check-input:focus:not(:checked) {
            --bs-form-switch-bg: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23c8873a'/%3e%3c/svg%3e");
        }
        .btn-link { --bs-btn-color: var(--ks-espresso); --bs-btn-hover-color: var(--ks-crema); }
        .card { border: 0; box-shadow: 0 1px 2px rgba(59, 36, 24, .08), 0 8px 24px rgba(59, 36, 24, .06); }
        .table > thead th { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: #7a6152; }
        /* td.qty-* beats Bootstrap's .table cell colour rule */
        .qty-in, .table td.qty-in { color: #2f7d4f; font-weight: 600; }
        .qty-out, .table td.qty-out { color: #a5432a; font-weight: 600; }
        .kpi-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: #7a6152; }
        .kpi-value { font-size: 1.75rem; font-weight: 700; color: var(--ks-espresso); line-height: 1.2; margin: .25rem 0; }
        .kpi-hero { font-size: 3.25rem; font-weight: 800; line-height: 1; margin: .35rem 0; }
        a.kpi { color: inherit; transition: transform .15s ease, box-shadow .15s ease; }
        a.kpi:hover, a.kpi:focus-visible { transform: translateY(-2px); box-shadow: 0 2px 4px rgba(59, 36, 24, .1), 0 12px 28px rgba(59, 36, 24, .12); }
        .kpi-lead { background: var(--ks-espresso); color: var(--ks-milk) !important; }
        .kpi-lead .kpi-label { color: var(--ks-crema); }
        .meter-row + .meter-row { margin-top: .9rem; }
        .meter { height: .5rem; background: #eadfd2; }
        .meter .progress-bar { background: var(--ks-crema); border-radius: 4px; }
        @media print {
            .navbar, .no-print { display: none !important; }
            body { background: #fff; }
            .btn-outline-primary {
            --bs-btn-color: var(--ks-espresso); --bs-btn-border-color: var(--ks-espresso);
            --bs-btn-hover-bg: var(--ks-espresso); --bs-btn-hover-border-color: var(--ks-espresso); --bs-btn-hover-color: var(--ks-milk);
            --bs-btn-active-bg: #2a190f; --bs-btn-active-border-color: #2a190f; --bs-btn-focus-shadow-rgb: 200, 135, 58;
        }
        .btn-link { --bs-btn-color: var(--ks-espresso); --bs-btn-hover-color: var(--ks-crema); }
        .card { box-shadow: none; }
        }
        @media (prefers-reduced-motion: reduce) { a.kpi { transition: none; } }
    </style>
</head>
<body>
@auth
    <nav class="navbar navbar-expand-md navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">Kopi<span>Stok</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
                    aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="nav">
                <ul class="navbar-nav me-auto">
                    @foreach ([
                        'dashboard' => ['Dashboard', 'dashboard'],
                        'items.index' => ['Items', 'items.*'],
                        'stock-ins.index' => ['Stock In', 'stock-ins.*'],
                        'stock-outs.index' => ['Stock Out', 'stock-outs.*'],
                        'reports.stock' => ['Reports', 'reports.*'],
                        'categories.index' => ['Categories', 'categories.*'],
                        'suppliers.index' => ['Suppliers', 'suppliers.*'],
                    ] as $route => [$label, $pattern])
                        <li class="nav-item">
                            <a class="nav-link @if (request()->routeIs($pattern)) active @endif"
                               @if (request()->routeIs($pattern)) aria-current="page" @endif
                               href="{{ route($route) }}">{{ $label }}</a>
                        </li>
                    @endforeach
                    @if (auth()->user()->hasRole('admin'))
                        <li class="nav-item">
                            <a class="nav-link @if (request()->routeIs('users.*')) active @endif"
                               @if (request()->routeIs('users.*')) aria-current="page" @endif
                               href="{{ route('users.index') }}">Users</a>
                        </li>
                    @endif
                </ul>
                <span class="navbar-text me-3">
                    {{ auth()->user()->name }}
                    <span class="badge text-bg-light text-uppercase">{{ auth()->user()->role?->name }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-light">Log out</button>
                </form>
            </div>
        </div>
    </nav>
@endauth

<main class="container pb-5">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @error('stock')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
