@extends('layouts.app')

@php
    use App\Support\Icons;
    $polyPoints = implode(' ', array_map(fn ($p) => $p[0] . ',' . $p[1], $points));
    $netLabel = $netBalance < 0
        ? '− $' . number_format(abs($netBalance), 0, ',', '.')
        : Icons::money($netBalance);
@endphp

@section('content')
    <div class="report-tabs">
        @foreach ($tabs as $t)
            <a href="{{ route('reports', ['tipo' => $t]) }}" class="{{ $activeTab === $t ? 'active' : '' }}">{{ $t }}</a>
        @endforeach
    </div>

    <div class="report-toolbar panel">
        <div>
            <label>Rango de fechas</label>
            <div class="date-range">
                {!! Icons::svg('calendar', 18) !!} 01 {{ $shortMonth }} {{ $now->year }} <b>—</b> {{ $datePill }}
            </div>
        </div>
        <a href="{{ route('reports', ['tipo' => $activeTab]) }}" class="btn secondary">Aplicar filtros</a>
        <div class="toolbar-spacer"></div>
        <a href="{{ route('reports.export') }}" class="btn export">
            {!! Icons::svg('download') !!} Exportar reporte
        </a>
    </div>

    <div class="report-stats">
        <article class="stat-card purple">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('cart') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Ventas totales</p>
            <h2>{{ Icons::money($salesTotal) }}</h2>
            <small>Suma de {{ $salesCount }} ventas registradas</small>
        </article>

        <article class="stat-card pink">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('chart') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Número de ventas</p>
            <h2>{{ $salesCount }}</h2>
            <small>Promedio de {{ Icons::money($avgSale) }}</small>
        </article>

        <article class="stat-card yellow">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('wallet') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Balance neto</p>
            <h2>{{ $netLabel }}</h2>
            <small>Ventas menos gastos registrados</small>
        </article>
    </div>

    <div class="dashboard-grid reports-grid">
        <section class="panel chart-panel">
            <div class="panel-title">
                <div>
                    <h3>{{ $activeTab }} · {{ $fullMonth }} {{ $now->year }}</h3>
                    <p>Comportamiento durante el periodo elegido</p>
                </div>
            </div>
            <div class="line-chart">
                <div class="line-area"></div>
                <svg viewBox="0 0 700 180" preserveAspectRatio="none">
                    <polyline points="{{ $polyPoints }}" fill="none" stroke="#e5006c" stroke-width="4"/>
                    @foreach ($points as $pt)
                        <circle cx="{{ $pt[0] }}" cy="{{ $pt[1] }}" r="5" fill="#fff" stroke="#e5006c" stroke-width="3"/>
                    @endforeach
                </svg>
                <div class="x-labels">
                    <span>1 {{ $shortMonth }}</span>
                    <span>6 {{ $shortMonth }}</span>
                    <span>12 {{ $shortMonth }}</span>
                    <span>18 {{ $shortMonth }}</span>
                    <span>{{ $now->day }} {{ $shortMonth }}</span>
                </div>
            </div>
        </section>

        <section class="panel top-products">
            <div class="panel-title">
                <div>
                    <h3>Productos más vendidos</h3>
                    <p>Top 5 del periodo</p>
                </div>
            </div>
            @forelse ($topProducts as $idx => $prod)
                <div class="rank">
                    <b>{{ $idx + 1 }}</b>
                    <div>
                        <strong>{{ $prod['name'] }}</strong>
                        <span>{{ $prod['units'] }} unidades</span>
                    </div>
                    <em>{{ Icons::money($prod['total']) }}</em>
                </div>
            @empty
                <div class="empty-row">Aún no hay productos vendidos registrados</div>
            @endforelse
        </section>
    </div>
@endsection
