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

    @if ($doneSale)
        <section class="sale-done-banner" style="margin-bottom:18px;padding:16px 22px;border-radius:14px;background:#eafbf2;border:2px solid #22b07d;display:flex;align-items:center;justify-content:space-between;gap:16px">
            <div style="display:flex;align-items:center;gap:12px">
                <span style="width:40px;height:40px;border-radius:50%;background:#22b07d;color:#fff;display:grid;place-items:center">{!! Icons::svg('check', 20) !!}</span>
                <div>
                    <strong style="font-size:15px;color:#14593e;display:block">Venta {{ $doneSale['id'] }} registrada</strong>
                    <span style="font-size:12px;color:#3d6b58">Total: {{ Icons::money($doneSale['total']) }} · {{ $doneSale['method'] }}</span>
                </div>
            </div>
            @if (!empty($doneSale['change']) && $doneSale['change'] > 0)
                <div style="background:#0f7a50;color:#fff;padding:10px 22px;border-radius:12px;text-align:right">
                    <span style="display:block;font-size:11px;font-weight:800;letter-spacing:.8px;text-transform:uppercase">Cambio</span>
                    <strong style="display:block;font:800 32px/1.1 'Nunito',sans-serif;color:#fff">{{ Icons::money($doneSale['change']) }}</strong>
                </div>
            @endif
        </section>
    @endif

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

                @php
                    $activeMethod = ($posOptions['method'] ?? 'Efectivo') === 'Efectivo' ? 'Efectivo' : 'Transferencia';
                @endphp
                <label class="payment-label">Método de pago</label>
                <div class="payment-grid">
                    @foreach (['Efectivo', 'Transferencia'] as $m)
                        <form method="POST" action="{{ route('sales.cart.options') }}">
                            @csrf
                            <input type="hidden" name="method" value="{{ $m }}">
                            <button type="submit" style="width:100%" class="{{ $activeMethod === $m ? 'selected' : '' }}">
                                {{ $m }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('sales.register') }}" enctype="multipart/form-data">
                    @csrf
                    <button type="submit" name="calc_change" value="1" aria-hidden="true" tabindex="-1" style="position:absolute;width:0;height:0;padding:0;border:0;overflow:hidden"></button>

                    @if ($activeMethod === 'Transferencia')
                        @php
                            $transferOptions = ['Nequi', 'Ahorro Bancolombia', 'DaviPlata', 'Llave', 'Crédito', 'Credi-contado'];
                            $selectedTransfer = $posOptions['transfer_option'] ?? 'Nequi';
                            $receipts = is_array($posOptions['receipts'] ?? null) ? $posOptions['receipts'] : [];
                        @endphp
                        <div class="client-select" style="margin-bottom:12px">
                            <label>Seleccionar transferencia</label>
                            <select name="transfer_option" required>
                                @foreach ($transferOptions as $opt)
                                    <option value="{{ $opt }}" {{ $selectedTransfer === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="margin-bottom:14px;padding:12px;border-radius:11px;background:#faf7fc;border:1px dashed #c9b4da">
                            <label style="display:block;font-size:11px;font-weight:700;color:#4d4656;margin-bottom:6px">
                                Subir comprobante de transferencia (imagen)
                            </label>
                            <div style="display:grid;grid-template-columns:1fr auto;gap:6px;align-items:center">
                                <input type="file" name="receipt_images[]" accept="image/*" multiple style="font-size:11px;padding:7px;background:#fff;border:1px solid #ded9e4;border-radius:8px;width:100%">
                                <button type="submit" name="upload_receipt" value="1" formnovalidate class="btn secondary" style="height:36px;padding:0 11px;font-size:11px;color:var(--purple);border-color:#ebd4e2;background:#fff8fc">
                                    Leer imagen
                                </button>
                            </div>
                            <small style="display:block;font-size:10px;color:#817a8d;margin-top:5px">
                                Sube la captura de cada transferencia para extraer automáticamente el dinero recibido.
                            </small>

                            @if (!empty($receipts))
                                <div style="margin-top:10px;display:flex;flex-direction:column;gap:6px">
                                    @foreach ($receipts as $rec)
                                        <div style="display:flex;align-items:center;gap:8px;padding:6px 8px;background:#fff;border:1px solid #ece4f0;border-radius:8px">
                                            <a href="{{ asset($rec['url']) }}" target="_blank" title="Ver imagen completa">
                                                <img src="{{ asset($rec['url']) }}" alt="Comprobante" style="width:36px;height:36px;object-fit:cover;border-radius:6px;border:1px solid #eee">
                                            </a>
                                            <div style="flex:1;min-width:0">
                                                <strong style="display:block;font-size:11px;color:#2e2538">{{ $rec['type'] }}</strong>
                                                <span style="font-size:11px;font-weight:700;color:#0f7a50">
                                                    {{ ($rec['amount'] ?? 0) > 0 ? Icons::money($rec['amount']) : 'Monto no detectado' }}
                                                </span>
                                            </div>
                                            <button type="submit" name="remove_receipt" value="{{ $rec['id'] }}" formnovalidate title="Quitar comprobante" style="border:0;background:none;color:#d35470;font-size:16px;font-weight:700;padding:0 4px">×</button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="received-field-wrap">
                        <label class="field">
                            <span class="label-row">Dinero recibido{{ $activeMethod === 'Efectivo' ? '' : ' (opcional)' }}</span>
                            <div style="display:grid;grid-template-columns:1fr auto;gap:7px">
                                <input name="received" value="{{ $received > 0 ? number_format($received, 0, '', '') : '' }}" placeholder="$ 0" autocomplete="off" style="width:100%;font-weight:700;font-size:15px">
                                <button type="submit" name="calc_change" value="1" class="btn secondary" style="height:44px;padding:0 12px;font-size:11px">Calcular</button>
                            </div>
                        </label>
                    </div>

                    @if ($missingAmount > 0 || session('sale_error'))
                        @php
                            $faltanteVal = $missingAmount > 0 ? $missingAmount : $finalTotal;
                        @endphp
                        <div class="shortage-box" style="margin-top:12px;padding:14px 16px;border-radius:12px;background:#fff0f3;border:2px solid #e24468;text-align:center">
                            <span style="display:block;font-size:12px;font-weight:800;letter-spacing:.8px;color:#be1e45;text-transform:uppercase">Faltante</span>
                            <strong style="display:block;font:800 32px/1.15 'Nunito',sans-serif;color:#c81d46;margin-top:2px">{{ Icons::money($faltanteVal) }}</strong>
                        </div>
                    @elseif ($changeAmount > 0)
                        <div class="change-box" style="margin-top:12px;padding:14px 16px;border-radius:12px;background:#e7fbf1;border:2px solid #22b07d;text-align:center">
                            <span style="display:block;font-size:12px;font-weight:800;letter-spacing:.8px;color:#137550;text-transform:uppercase">Cambio</span>
                            <strong style="display:block;font:800 34px/1.15 'Nunito',sans-serif;color:#0b6b46;margin-top:2px">{{ Icons::money($changeAmount) }}</strong>
                        </div>
                    @endif

                    <div class="client-select" style="margin-top:12px">
                        <label>Cliente (opcional)</label>
                        <select name="customer_id">
                            <option value="" {{ empty($posOptions['customer_id']) ? 'selected' : '' }}>Cliente general</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c['id'] }}" {{ (int) ($posOptions['customer_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' }}>{{ $c['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="method" value="{{ $activeMethod }}">

                    <button type="submit" name="confirm_sale" value="1" class="btn primary sale-btn" {{ empty($cart) ? 'disabled' : '' }}>
                        Registrar venta {!! Icons::svg('arrow') !!}
                    </button>
                </form>

                <p class="secure-note">La venta quedará guardada automáticamente en la base de datos</p>
            </aside>
        </div>
    @else
        <section class="panel data-panel">
            <form method="GET" action="{{ route('sales') }}" class="history-toolbar" style="flex-wrap:wrap;gap:10px">
                <input type="hidden" name="tab" value="history">
                <div class="search-box" style="min-width:240px">
                    {!! Icons::svg('search', 19) !!}
                    <input name="q" value="{{ $historySearch }}" placeholder="Buscar por nombre...">
                </div>

                <label class="date-range" style="gap:8px;padding:0 12px;height:42px;cursor:pointer">
                    {!! Icons::svg('calendar', 17) !!}
                    <span style="font-weight:700;color:#6d6574">Desde:</span>
                    <input type="date" name="desde" value="{{ $dateFrom }}" style="border:0;outline:0;font-size:12px;color:#312a39;background:transparent;cursor:pointer">
                </label>

                <label class="date-range" style="gap:8px;padding:0 12px;height:42px;cursor:pointer">
                    {!! Icons::svg('calendar', 17) !!}
                    <span style="font-weight:700;color:#6d6574">Hasta:</span>
                    <input type="date" name="hasta" value="{{ $dateTo }}" style="border:0;outline:0;font-size:12px;color:#312a39;background:transparent;cursor:pointer">
                </label>

                <button type="submit" class="btn secondary">Buscar</button>
                @if ($historySearch !== '' || $dateFrom !== '' || $dateTo !== '')
                    <a href="{{ route('sales', ['tab' => 'history']) }}" class="text-btn">Limpiar</a>
                @endif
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
@endsection
