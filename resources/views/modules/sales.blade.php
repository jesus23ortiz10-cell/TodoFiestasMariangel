@extends('layouts.app')

@php
    use App\Support\Icons;
    $doneSale = session('done_sale');
@endphp

@section('content')
    <div class="tabs">
        <a href="{{ route('sales', ['tab' => 'pos']) }}" class="{{ $tab === 'pos' ? 'active' : '' }}">Nueva venta</a>
        <a href="{{ route('sales', ['tab' => 'history']) }}" class="{{ $tab === 'history' ? 'active' : '' }}">Historial de ventas</a>
    </div>

    @if ($tab === 'pos')
        <div class="pos-grid">
            <section>
                <div class="scan-card">
                    <div class="scan-title">
                        <span>{!! Icons::svg('scan') !!}</span>
                        <div>
                            <h3>Escanea el producto</h3>
                            <p>Usa el lector o escribe el código de barras o nombre</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('sales.cart.add') }}" class="scan-input">
                        @csrf
                        <input name="code" list="pos-products-list" placeholder="Código de barras o nombre" autofocus>
                        <datalist id="pos-products-list">
                            @foreach ($products as $prod)
                                <option value="{{ $prod['code'] ?: $prod['name'] }}">{{ $prod['name'] }} — {{ Icons::money($prod['price']) }} (Stock: {{ $prod['stock'] }})</option>
                            @endforeach
                        </datalist>
                        <button type="submit" class="btn primary">Agregar</button>
                    </form>
                </div>

                <div class="panel cart-panel">
                    <div class="panel-title">
                        <div>
                            <h3>Productos de la venta</h3>
                            <p>{{ count($cart) }} productos diferentes</p>
                        </div>
                        <form method="POST" action="{{ route('sales.cart.clear') }}">
                            @csrf
                            <button type="submit" class="text-danger">Vaciar venta</button>
                        </form>
                    </div>

                    <div class="cart-head">
                        <span>PRODUCTO</span>
                        <span>CANTIDAD</span>
                        <span>PRECIO</span>
                        <span>SUBTOTAL</span>
                        <span></span>
                    </div>

                    @forelse ($cart as $item)
                        <div class="cart-row">
                            <div>
                                <strong>{{ $item['name'] }}</strong>
                                <small>{{ $item['code'] }}</small>
                            </div>

                            <div class="stepper">
                                <form method="POST" action="{{ route('sales.cart.qty') }}">
                                    @csrf
                                    <input type="hidden" name="code" value="{{ $item['code'] }}">
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit">−</button>
                                </form>
                                <span>{{ $item['qty'] }}</span>
                                <form method="POST" action="{{ route('sales.cart.qty') }}">
                                    @csrf
                                    <input type="hidden" name="code" value="{{ $item['code'] }}">
                                    <input type="hidden" name="delta" value="1">
                                    <button type="submit">+</button>
                                </form>
                            </div>

                            <span>{{ Icons::money($item['price']) }}</span>
                            <strong>{{ Icons::money((int) $item['price'] * (int) $item['qty']) }}</strong>

                            <form method="POST" action="{{ route('sales.cart.remove') }}">
                                @csrf
                                <input type="hidden" name="code" value="{{ $item['code'] }}">
                                <button type="submit" class="remove">×</button>
                            </form>
                        </div>
                    @empty
                        <div class="empty-row">Escanea o escribe un producto arriba para agregarlo a la venta</div>
                    @endforelse
                </div>
            </section>

            <aside class="checkout panel">
                <h3>Resumen de venta</h3>

                <div class="summary-lines">
                    <p>
                        <span>Subtotal</span>
                        <strong>{{ Icons::money($subtotal) }}</strong>
                    </p>
                    <p>
                        <span>Descuento</span>
                        <form method="POST" action="{{ route('sales.cart.options') }}" style="display:inline">
                            @csrf
                            <input type="hidden" name="toggle_discount" value="1">
                            <button type="submit">
                                {{ $discount > 0 ? '− ' . Icons::money($discount) . ' · Quitar' : '+ Agregar' }}
                            </button>
                        </form>
                    </p>
                    <p class="grand">
                        <span>Total a pagar</span>
                        <strong>{{ Icons::money($finalTotal) }}</strong>
                    </p>
                </div>

                <label class="payment-label">Método de pago</label>
                <div class="payment-grid">
                    @foreach (['Efectivo', 'Nequi', 'Daviplata', 'Transferencia'] as $m)
                        <form method="POST" action="{{ route('sales.cart.options') }}">
                            @csrf
                            <input type="hidden" name="method" value="{{ $m }}">
                            <button type="submit" style="width:100%" class="{{ ($posOptions['method'] ?? 'Efectivo') === $m ? 'selected' : '' }}">
                                {{ $m }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('sales.cart.options') }}" style="margin-bottom:10px">
                    @csrf
                    <label class="field">Dinero recibido (presiona Enter para calcular cambio)
                        <input name="received" value="{{ $received > 0 ? $received : '' }}" placeholder="$ 0">
                    </label>
                </form>

                @if ($changeAmount > 0)
                    <div class="change-hint">
                        <span>Cambio a devolver</span>
                        <strong>{{ Icons::money($changeAmount) }}</strong>
                    </div>
                @endif

                <form method="POST" action="{{ route('sales.register') }}">
                    @csrf
                    <div class="client-select" style="margin-top:12px">
                        <label>Cliente (opcional)</label>
                        <select name="customer_id">
                            <option value="" {{ empty($posOptions['customer_id']) ? 'selected' : '' }}>Cliente general</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c['id'] }}" {{ (int) ($posOptions['customer_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' }}>{{ $c['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="method" value="{{ $posOptions['method'] ?? 'Efectivo' }}">

                    <button type="submit" class="btn primary sale-btn" {{ empty($cart) ? 'disabled' : '' }}>
                        Registrar venta {!! Icons::svg('arrow') !!}
                    </button>
                </form>

                <p class="secure-note">La venta quedará guardada automáticamente en la base de datos</p>
            </aside>
        </div>
    @else
        <section class="panel data-panel">
            <form method="GET" action="{{ route('sales') }}" class="history-toolbar">
                <input type="hidden" name="tab" value="history">
                <div class="search-box">
                    {!! Icons::svg('search', 19) !!}
                    <input name="q" value="{{ $historySearch }}" placeholder="Buscar por número o cliente...">
                </div>
                <button type="submit" class="btn secondary">Buscar</button>
                <div class="date-range">
                    {!! Icons::svg('calendar', 18) !!}
                    <span>{{ $datePill }}</span>
                </div>
                <div class="range-total">
                    <span>Total del rango</span>
                    <strong>{{ Icons::money($rangeTotal) }}</strong>
                </div>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>N.º VENTA</th>
                        <th>FECHA Y HORA</th>
                        <th>CLIENTE</th>
                        <th>MÉTODO</th>
                        <th>PRODUCTOS</th>
                        <th>TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filteredSales as $r)
                        <tr>
                            <td>{{ $r['id'] }}</td>
                            <td>{{ $r['date'] }} · {{ $r['time'] }}</td>
                            <td>{{ $r['customer'] }}</td>
                            <td><span class="pay-tag">{{ $r['method'] }}</span></td>
                            <td>{{ $r['items_count'] }}</td>
                            <td><strong>{{ Icons::money($r['total']) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-row">No se encontraron ventas</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($doneSale)
        <div class="success-toast">
            <span>{!! Icons::svg('check') !!}</span>
            <div>
                <strong>Venta registrada con éxito</strong>
                <p>Venta {{ $doneSale['id'] }} · {{ Icons::money($doneSale['total']) }} · {{ $doneSale['method'] }}</p>
            </div>
        </div>
    @endif
@endsection
