@extends('layouts.app')

@php
    use App\Support\Icons;
    $polyPoints = implode(' ', array_map(fn ($p) => $p[0] . ',' . $p[1], $points));
    $netLabel = $netBalance < 0
        ? '− $' . number_format(abs($netBalance), 0, ',', '.')
        : Icons::money($netBalance);

    $baseQuery = array_filter([
        'tipo' => $activeTab,
        'desde' => $dateFrom !== '' ? $dateFrom : null,
        'hasta' => $dateTo !== '' ? $dateTo : null,
    ]);

    $periodText = ($dateFrom !== '' || $dateTo !== '')
        ? (($dateFrom ?: 'Inicio') . ' al ' . ($dateTo ?: 'Hoy'))
        : ('Todo el historial (' . $fullMonth . ' ' . $now->year . ')');
@endphp

@section('content')
    <div class="report-tabs">
        @foreach ($tabs as $t)
            <a href="{{ route('reports', array_filter(['tipo' => $t, 'desde' => $dateFrom ?: null, 'hasta' => $dateTo ?: null])) }}" class="{{ $activeTab === $t ? 'active' : '' }}">{{ $t }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('reports') }}" class="report-toolbar panel" style="flex-wrap:wrap;align-items:flex-end;gap:12px">
        <input type="hidden" name="tipo" value="{{ $activeTab }}">

        <div>
            <label>Desde</label>
            <label class="date-range" style="cursor:pointer;gap:8px;padding:0 12px;height:42px">
                {!! Icons::svg('calendar', 17) !!}
                <input type="date" name="desde" value="{{ $dateFrom }}" style="border:0;outline:0;font-size:12px;color:#312a39;background:transparent;cursor:pointer">
            </label>
        </div>

        <div>
            <label>Hasta</label>
            <label class="date-range" style="cursor:pointer;gap:8px;padding:0 12px;height:42px">
                {!! Icons::svg('calendar', 17) !!}
                <input type="date" name="hasta" value="{{ $dateTo }}" style="border:0;outline:0;font-size:12px;color:#312a39;background:transparent;cursor:pointer">
            </label>
        </div>

        <button type="submit" class="btn secondary" style="height:42px">Aplicar filtros</button>
        @if ($dateFrom !== '' || $dateTo !== '')
            <a href="{{ route('reports', ['tipo' => $activeTab]) }}" class="text-btn" style="height:42px;align-items:center">Limpiar fechas</a>
        @endif

        <div class="toolbar-spacer"></div>

        <a href="{{ route('reports.export', array_filter(['desde' => $dateFrom ?: null, 'hasta' => $dateTo ?: null])) }}" class="btn export" style="height:42px">
            {!! Icons::svg('download') !!} Exportar reporte
        </a>
    </form>

    <div class="report-stats">
        <a href="{{ route('reports', array_merge($baseQuery, ['detalle' => 'ventas'])) }}" class="stat-card purple clickable">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('cart') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Ventas totales</p>
            <h2>{{ Icons::money($salesTotal) }}</h2>
            <small>Suma de {{ $salesCount }} {{ $salesCount === 1 ? 'venta registrada' : 'ventas registradas' }}</small>
        </a>

        <a href="{{ route('reports', array_merge($baseQuery, ['detalle' => 'promedio'])) }}" class="stat-card pink clickable">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('chart') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Número de ventas</p>
            <h2>{{ $salesCount }}</h2>
            <small>Promedio de {{ Icons::money($avgSale) }}</small>
        </a>

        <a href="{{ route('reports', array_merge($baseQuery, ['detalle' => 'balance'])) }}" class="stat-card yellow clickable">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('wallet') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Balance neto</p>
            <h2>{{ $netLabel }}</h2>
            <small>
                @if ($netBalance > 0)
                    <b style="color:#157a52">● Ganancia</b> · Ventas menos gastos ({{ Icons::money($expensesTotal) }})
                @elseif ($netBalance < 0)
                    <b style="color:#c81d46">● Pérdida</b> · Ventas menos gastos ({{ Icons::money($expensesTotal) }})
                @else
                    Ventas menos gastos registrados ({{ Icons::money($expensesTotal) }})
                @endif
            </small>
        </a>
    </div>

    <div class="dashboard-grid reports-grid">
        <section class="panel chart-panel">
            <div class="panel-title">
                <div>
                    <h3>{{ $activeTab }} · {{ $periodText }}</h3>
                    <p>Comportamiento durante el rango de fechas elegido</p>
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
                    @if ($dateFrom !== '' || $dateTo !== '')
                        <span>{{ $dateFrom ?: 'Inicio' }}</span>
                        <span>Tramo seleccionado</span>
                        <span>{{ $dateTo ?: 'Hoy' }}</span>
                    @else
                        <span>1 {{ $shortMonth }}</span>
                        <span>6 {{ $shortMonth }}</span>
                        <span>12 {{ $shortMonth }}</span>
                        <span>18 {{ $shortMonth }}</span>
                        <span>{{ $now->day }} {{ $shortMonth }}</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="panel top-products">
            <div class="panel-title">
                <div>
                    <h3>Productos más vendidos</h3>
                    <p>Top 5 en el rango elegido</p>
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
                <div class="empty-row">No hay productos vendidos en estas fechas</div>
            @endforelse
        </section>
    </div>

    @if ($detailModal === 'ventas')
        <div class="modal-backdrop">
            <div class="modal" style="width:680px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">DETALLE DE REPORTE · {{ strtoupper($periodText) }}</span>
                        <h2>Detalle de ventas totales ({{ Icons::money($salesTotal) }})</h2>
                    </div>
                    <a href="{{ route('reports', $baseQuery) }}" class="modal-close-link">×</a>
                </div>
                <div class="detail-list" style="max-height:420px;overflow-y:auto">
                    @forelse ($filteredSales as $s)
                        <div class="detail-item">
                            <span>
                                <strong>{{ $s['id'] }}</strong> · {{ $s['date'] }} ({{ $s['time'] }}) · {{ $s['customer'] }}
                                <small class="pay-tag" style="margin-left:6px">{{ $s['method'] }}</small>
                            </span>
                            <strong>{{ Icons::money($s['total']) }}</strong>
                        </div>
                    @empty
                        <div class="empty-row">No se registraron ventas en este rango de fechas</div>
                    @endforelse

                    <div class="form-actions">
                        <a href="{{ route('sales', array_filter(['tab' => 'history', 'desde' => $dateFrom ?: null, 'hasta' => $dateTo ?: null])) }}" class="btn secondary">Ver en Historial de ventas</a>
                        <a href="{{ route('reports', $baseQuery) }}" class="btn primary">Cerrar</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($detailModal === 'promedio')
        <div class="modal-backdrop">
            <div class="modal" style="width:620px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">DETALLE DE ESTADÍSTICAS · {{ strtoupper($periodText) }}</span>
                        <h2>Resumen y promedio de ventas</h2>
                    </div>
                    <a href="{{ route('reports', $baseQuery) }}" class="modal-close-link">×</a>
                </div>
                <div class="detail-list">
                    <div class="detail-item"><span>Número total de ventas</span><strong>{{ $salesCount }}</strong></div>
                    <div class="detail-item"><span>Unidades totales vendidas</span><strong>{{ $totalUnitsSold }} productos</strong></div>
                    <div class="detail-item"><span>Promedio por venta</span><strong>{{ Icons::money($avgSale) }}</strong></div>
                    <div class="detail-item">
                        <span>Venta más alta del periodo</span>
                        <strong>{{ $maxSale ? ($maxSale['id'] . ' · ' . Icons::money($maxSale['total'])) : '—' }}</strong>
                    </div>
                    <div class="detail-item">
                        <span>Venta más baja del periodo</span>
                        <strong>{{ $minSale ? ($minSale['id'] . ' · ' . Icons::money($minSale['total'])) : '—' }}</strong>
                    </div>

                    @if (!empty($byMethod))
                        <div style="margin-top:8px;font-size:11px;font-weight:800;color:#7a7284;text-transform:uppercase">Desglose por método de pago</div>
                        @foreach ($byMethod as $methodName => $mData)
                            <div class="detail-item">
                                <span>{{ $methodName }} ({{ $mData['count'] }} {{ $mData['count'] === 1 ? 'venta' : 'ventas' }})</span>
                                <strong>{{ Icons::money($mData['total']) }}</strong>
                            </div>
                        @endforeach
                    @endif

                    <div class="form-actions">
                        <a href="{{ route('reports', $baseQuery) }}" class="btn primary">Cerrar</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($detailModal === 'balance')
        <div class="modal-backdrop">
            <div class="modal" style="width:680px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">BALANCE DEL PERIODO · {{ strtoupper($periodText) }}</span>
                        <h2>Detalle de Ganancia / Pérdida</h2>
                    </div>
                    <a href="{{ route('reports', $baseQuery) }}" class="modal-close-link">×</a>
                </div>
                <div class="detail-list" style="max-height:460px;overflow-y:auto">
                    @if ($netBalance > 0)
                        <div style="padding:14px 16px;border-radius:12px;background:#e7fbf1;border:2px solid #22b07d;text-align:center">
                            <span style="display:block;font-size:11px;font-weight:800;color:#137550;text-transform:uppercase">Resultado en estas fechas: Ganancia</span>
                            <strong style="display:block;font:800 30px/1.15 'Nunito',sans-serif;color:#0b6b46;margin-top:2px">+ {{ Icons::money($netBalance) }}</strong>
                        </div>
                    @elseif ($netBalance < 0)
                        <div style="padding:14px 16px;border-radius:12px;background:#fff0f3;border:2px solid #e24468;text-align:center">
                            <span style="display:block;font-size:11px;font-weight:800;color:#be1e45;text-transform:uppercase">Resultado en estas fechas: Pérdida</span>
                            <strong style="display:block;font:800 30px/1.15 'Nunito',sans-serif;color:#c81d46;margin-top:2px">{{ $netLabel }}</strong>
                        </div>
                    @else
                        <div style="padding:14px 16px;border-radius:12px;background:#f6f4f8;border:1px solid #ded9e4;text-align:center">
                            <span style="display:block;font-size:11px;font-weight:800;color:#6d6574;text-transform:uppercase">Resultado en estas fechas: Sin ganancia ni pérdida</span>
                            <strong style="display:block;font:800 28px/1.15 'Nunito',sans-serif;color:#312a39;margin-top:2px">$ 0</strong>
                        </div>
                    @endif

                    <div class="detail-item">
                        <span>(+) Total ingresos por ventas ({{ $salesCount }} {{ $salesCount === 1 ? 'venta' : 'ventas' }})</span>
                        <strong style="color:#137550">{{ Icons::money($salesTotal) }}</strong>
                    </div>
                    <div class="detail-item">
                        <span>(−) Total gastos operativos ({{ count($filteredExpenses) }} {{ count($filteredExpenses) === 1 ? 'gasto' : 'gastos' }})</span>
                        <strong style="color:#c81d46">− {{ Icons::money($expensesTotal) }}</strong>
                    </div>
                    <div class="detail-item">
                        <span><strong>(=) Balance neto final</strong></span>
                        <strong>{{ $netLabel }}</strong>
                    </div>

                    @if (!empty($filteredExpenses))
                        <div style="margin-top:8px;font-size:11px;font-weight:800;color:#7a7284;text-transform:uppercase">Gastos descontados en este rango</div>
                        @foreach ($filteredExpenses as $exp)
                            <div class="detail-item">
                                <span>{{ $exp['date'] }} · <strong>{{ $exp['concept'] }}</strong>{{ $exp['description'] ? ' (' . $exp['description'] . ')' : '' }}</span>
                                <strong style="color:#c81d46">− {{ Icons::money($exp['total']) }}</strong>
                            </div>
                        @endforeach
                    @endif

                    <div class="form-actions">
                        <a href="{{ route('expenses') }}" class="btn secondary">Ir a Gastos</a>
                        <a href="{{ route('reports', $baseQuery) }}" class="btn primary">Cerrar</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
