@extends('layouts.app')

@php
    use App\Support\Icons;
@endphp

@section('content')
    <div class="stats-grid">
        <a href="{{ route('sales') }}" class="stat-card purple clickable">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('cart') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Ventas de hoy</p>
            <h2>{{ Icons::money($todayTotal) }}</h2>
            <small>{{ count($todaySales) }} ventas registradas hoy ({{ $datePill }})</small>
        </a>

        <a href="{{ route('inventory', ['stock' => 'Stock bajo']) }}" class="stat-card pink clickable">
            <div class="stat-head">
                <div class="stat-icon">{!! Icons::svg('box') !!}</div>
                <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
            </div>
            <p>Stock bajo</p>
            <h2>{{ count($lowStockProducts) }} productos</h2>
            <small>Requieren tu atención</small>
        </a>

        @if ($isAdmin)
            <a href="{{ route('expenses') }}" class="stat-card yellow clickable">
                <div class="stat-head">
                    <div class="stat-icon">{!! Icons::svg('wallet') !!}</div>
                    <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
                </div>
                <p>Gastos del mes</p>
                <h2>{{ Icons::money($monthExpensesTotal) }}</h2>
                <small>{{ $monthExpensesCount }} gastos en {{ $fullMonth }}</small>
            </a>
        @else
            <a href="{{ route('customers') }}" class="stat-card yellow clickable">
                <div class="stat-head">
                    <div class="stat-icon">{!! Icons::svg('users') !!}</div>
                    <span>Ver detalle {!! Icons::svg('arrow', 15) !!}</span>
                </div>
                <p>Clientes registrados</p>
                <h2>{{ $customersCount }} clientes</h2>
                <small>Base de clientes activa</small>
            </a>
        @endif
    </div>

    <div class="dashboard-grid">
        <section class="panel chart-panel">
            <div class="panel-title">
                <div>
                    <h3>{{ $isWeek ? 'Ventas de la semana' : 'Ventas de ' . $fullMonth }}</h3>
                    <p>Ingresos diarios en miles de pesos</p>
                </div>
                <div class="period-pills">
                    <a href="{{ route('dashboard', ['periodo' => 'semana']) }}" class="{{ $isWeek ? 'active' : '' }}">Esta semana</a>
                    <a href="{{ route('dashboard', ['periodo' => 'mes']) }}" class="{{ !$isWeek ? 'active' : '' }}">Mes actual</a>
                </div>
            </div>

            <div class="chart">
                <div class="y-labels">
                    <span>$1M</span><span>$750K</span><span>$500K</span><span>$250K</span><span>$0</span>
                </div>
                <div class="bars">
                    @foreach ($bars as $i => $height)
                        <div class="bar-col">
                            <div class="bar" style="height: {{ $height }}%">
                                @if ($i === $highlightIdx)
                                    <b>{{ $highlightLabel }}</b>
                                @endif
                            </div>
                            <span>{{ $barLabels[$i] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="panel quick-panel">
            <div class="panel-title">
                <div>
                    <h3>Acciones rápidas</h3>
                    <p>Atajos para {{ $currentUser['role'] }}</p>
                </div>
            </div>

            <a href="{{ route('sales') }}">
                <span class="quick-icon q-purple">{!! Icons::svg('cart') !!}</span>
                <div><strong>Nueva venta</strong><small>Abrir punto de venta</small></div>
                {!! Icons::svg('arrow') !!}
            </a>

            @if ($isAdmin)
                <a href="{{ route('inventory', ['modal' => 'producto']) }}">
                    <span class="quick-icon q-pink">{!! Icons::svg('plus') !!}</span>
                    <div><strong>Agregar producto</strong><small>Registrar en inventario</small></div>
                    {!! Icons::svg('arrow') !!}
                </a>

                <a href="{{ route('expenses', ['modal' => 'gasto']) }}">
                    <span class="quick-icon q-yellow">{!! Icons::svg('wallet') !!}</span>
                    <div><strong>Registrar gasto</strong><small>Agregar gasto operativo</small></div>
                    {!! Icons::svg('arrow') !!}
                </a>
            @else
                <a href="{{ route('inventory') }}">
                    <span class="quick-icon q-pink">{!! Icons::svg('box') !!}</span>
                    <div><strong>Consultar inventario</strong><small>Revisar precios y existencias</small></div>
                    {!! Icons::svg('arrow') !!}
                </a>

                <a href="{{ route('customers', ['modal' => 'cliente']) }}">
                    <span class="quick-icon q-yellow">{!! Icons::svg('users') !!}</span>
                    <div><strong>Nuevo cliente</strong><small>Registrar cliente en sistema</small></div>
                    {!! Icons::svg('arrow') !!}
                </a>
            @endif
        </section>
    </div>

    <section class="panel recent">
        <div class="panel-title">
            <div>
                <h3>Ventas recientes</h3>
                <p>Últimos movimientos del día ({{ $datePill }})</p>
            </div>
            <a href="{{ route('sales', ['tab' => 'history']) }}" class="text-btn">
                Ver todas {!! Icons::svg('arrow', 15) !!}
            </a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>N.º VENTA</th>
                    <th>HORA</th>
                    <th>CLIENTE</th>
                    <th>PRODUCTOS</th>
                    <th>MÉTODO</th>
                    <th>TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentSales as $s)
                    <tr>
                        <td>{{ $s['id'] }}</td>
                        <td>{{ $s['time'] }}</td>
                        <td>{{ $s['customer'] }}</td>
                        <td>{{ $s['items_count'] }} productos</td>
                        <td><span class="pay-tag">{{ $s['method'] }}</span></td>
                        <td>{{ Icons::money($s['total']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-row">No hay ventas registradas hoy</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
