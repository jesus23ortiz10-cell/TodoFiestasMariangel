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
        <section class="sale-done-banner" style="margin-bottom:18px;padding:16px 22px;border-radius:14px;background:#eafbf2;border:2px solid #22b07d;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:12px">
                <span style="width:40px;height:40px;border-radius:50%;background:#22b07d;color:#fff;display:grid;place-items:center">{!! Icons::svg('check', 20) !!}</span>
                <div>
                    <strong style="font-size:15px;color:#14593e;display:block">Venta {{ $doneSale['id'] }} registrada</strong>
                    <span style="font-size:12px;color:#3d6b58">Total: {{ Icons::money($doneSale['total']) }} · {{ $doneSale['method'] }}</span>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                @if (!empty($doneSale['is_credi_contado']))
                    <div style="display:flex;gap:10px">
                        <div style="background:#0f7a50;color:#fff;padding:10px 18px;border-radius:12px;text-align:right">
                            <span style="display:block;font-size:10px;font-weight:800;letter-spacing:.8px;text-transform:uppercase">Pagó al contado</span>
                            <strong style="display:block;font:800 24px/1.15 'Nunito',sans-serif;color:#fff">{{ Icons::money($doneSale['cash_paid'] ?? 0) }}</strong>
                        </div>
                        <div style="background:#c81d46;color:#fff;padding:10px 18px;border-radius:12px;text-align:right">
                            <span style="display:block;font-size:10px;font-weight:800;letter-spacing:.8px;text-transform:uppercase">Queda debiendo</span>
                            <strong style="display:block;font:800 24px/1.15 'Nunito',sans-serif;color:#fff">{{ Icons::money($doneSale['credit_debt'] ?? 0) }}</strong>
                        </div>
                    </div>
                @elseif (!empty($doneSale['change']) && $doneSale['change'] > 0)
                    <div style="background:#0f7a50;color:#fff;padding:10px 22px;border-radius:12px;text-align:right">
                        <span style="display:block;font-size:11px;font-weight:800;letter-spacing:.8px;text-transform:uppercase">Cambio</span>
                        <strong style="display:block;font:800 32px/1.1 'Nunito',sans-serif;color:#fff">{{ Icons::money($doneSale['change']) }}</strong>
                    </div>
                @endif

                @if (!empty($doneSale['raw_id']))
                    <a href="{{ route('sales.invoice', ['id' => $doneSale['raw_id']]) }}" class="btn primary" style="height:44px;padding:0 18px;display:inline-flex;align-items:center;gap:8px;text-decoration:none">
                        🖨️ Imprimir factura
                    </a>
                @endif
            </div>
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

                @if ($activeMethod === 'Transferencia')
                    @php
                        $transferOptions = ['Nequi', 'Ahorro Bancolombia', 'DaviPlata', 'Llave', 'Crédito', 'Credi-contado'];
                        $selectedTransfer = $posOptions['transfer_option'] ?? 'Nequi';
                        $receipts = is_array($posOptions['receipts'] ?? null) ? $posOptions['receipts'] : [];
                    @endphp
                    <label class="payment-label">Seleccionar transferencia / modalidad</label>
                    <div class="payment-grid" style="margin-bottom:14px">
                        @foreach ($transferOptions as $opt)
                            <form method="POST" action="{{ route('sales.cart.options') }}">
                                @csrf
                                <input type="hidden" name="method" value="Transferencia">
                                <input type="hidden" name="transfer_option" value="{{ $opt }}">
                                <button type="submit" style="width:100%" class="{{ $selectedTransfer === $opt ? 'selected' : '' }}">
                                    {{ $opt }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('sales.register') }}" enctype="multipart/form-data">
                    @csrf
                    <button type="submit" name="calc_change" value="1" aria-hidden="true" tabindex="-1" style="position:absolute;width:0;height:0;padding:0;border:0;overflow:hidden"></button>

                    @if ($activeMethod === 'Transferencia')
                        <input type="hidden" name="transfer_option" value="{{ $selectedTransfer }}">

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
                                            <a href="{{ asset($rec['url']) }}" data-lightbox="1" title="Ver imagen (Esc para cerrar)">
                                                <img src="{{ asset($rec['url']) }}" alt="Comprobante" style="width:36px;height:36px;object-fit:cover;border-radius:6px;border:1px solid #eee;cursor:zoom-in">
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

                    @if (!empty($isCrediContado))
                        <div class="received-field-wrap" style="display:flex;flex-direction:column;gap:10px;padding:12px;border-radius:12px;background:#fff8fb;border:1px solid #f1d4e4">
                            <label class="field">
                                <span class="label-row">Cuánto paga al contado</span>
                                <div style="display:grid;grid-template-columns:1fr auto;gap:7px">
                                    <input name="received" value="{{ $received > 0 ? number_format($received, 0, '', '') : '' }}" placeholder="$ 0" autocomplete="off" style="width:100%;font-weight:700;font-size:15px">
                                    <button type="submit" name="calc_change" value="1" class="btn secondary" style="height:44px;padding:0 12px;font-size:11px">Calcular</button>
                                </div>
                            </label>

                            <label class="field">
                                <span class="label-row">Cuánto queda debiendo (Crédito)</span>
                                <input name="credit_debt" value="{{ ($creditDebt ?? 0) > 0 ? number_format($creditDebt, 0, '', '') : '' }}" placeholder="$ 0" autocomplete="off" style="width:100%;font-weight:700;font-size:15px;color:#c81d46;background:#fff0f3;border-color:#f5c2cf">
                            </label>

                            @if ($finalTotal > 0 && ($received > 0 || ($creditDebt ?? 0) > 0))
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:2px">
                                    <div style="padding:10px;border-radius:10px;background:#e7fbf1;border:1.5px solid #22b07d;text-align:center">
                                        <span style="display:block;font-size:10px;font-weight:800;color:#137550;text-transform:uppercase">Al contado</span>
                                        <strong style="display:block;font:800 20px/1.15 'Nunito',sans-serif;color:#0b6b46;margin-top:2px">{{ Icons::money(min($finalTotal, $received)) }}</strong>
                                    </div>
                                    <div style="padding:10px;border-radius:10px;background:#fff0f3;border:1.5px solid #e24468;text-align:center">
                                        <span style="display:block;font-size:10px;font-weight:800;color:#be1e45;text-transform:uppercase">Debe a crédito</span>
                                        <strong style="display:block;font:800 20px/1.15 'Nunito',sans-serif;color:#c81d46;margin-top:2px">{{ Icons::money($creditDebt ?? 0) }}</strong>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="received-field-wrap">
                            <label class="field">
                                <span class="label-row">Dinero recibido{{ $activeMethod === 'Efectivo' ? '' : ' (opcional)' }}</span>
                                <div style="display:grid;grid-template-columns:1fr auto;gap:7px">
                                    <input name="received" value="{{ $received > 0 ? number_format($received, 0, '', '') : '' }}" placeholder="$ 0" autocomplete="off" style="width:100%;font-weight:700;font-size:15px">
                                    <button type="submit" name="calc_change" value="1" class="btn secondary" style="height:44px;padding:0 12px;font-size:11px">Calcular</button>
                                </div>
                            </label>
                        </div>
                    @endif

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
                        <th>ESTADO</th>
                        <th>PRODUCTOS</th>
                        <th>TOTAL</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filteredSales as $r)
                        @php
                            $isCreditSale = !empty($r['is_credit']);
                            $payStatus = $r['payment_status'] ?? 'Pago';
                            $isPendingSale = $isCreditSale && $payStatus === 'Pendiente';
                            $abonarQuery = array_filter([
                                'tab' => 'history',
                                'abonar' => $r['raw_id'] ?? null,
                                'q' => $historySearch !== '' ? $historySearch : null,
                                'desde' => $dateFrom !== '' ? $dateFrom : null,
                                'hasta' => $dateTo !== '' ? $dateTo : null,
                            ], fn ($v) => $v !== null && $v !== '');
                        @endphp
                        <tr>
                            <td>{{ $r['id'] }}</td>
                            <td>{{ $r['date'] }} · {{ $r['time'] }}</td>
                            <td>{{ $r['customer'] }}</td>
                            <td><span class="pay-tag">{{ $r['method'] }}</span></td>
                            <td>
                                @if ($isCreditSale)
                                    <span class="{{ $isPendingSale ? 'status pending' : 'status paid' }}">
                                        {{ $isPendingSale ? 'Pendiente' : 'Pago' }}
                                    </span>
                                @else
                                    <span style="font-size:12px;color:#8c8393">—</span>
                                @endif
                            </td>
                            <td>{{ $r['items_count'] }}</td>
                            <td><strong>{{ Icons::money($r['total']) }}</strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                                    <a href="{{ route('sales.invoice', ['id' => $r['raw_id']]) }}" class="text-btn" style="display:inline-flex;align-items:center;gap:4px">
                                        🖨️ Imprimir factura
                                    </a>
                                    @if ($isCreditSale)
                                        <a href="{{ route('sales', $abonarQuery) }}" class="text-btn" style="display:inline-flex;align-items:center;gap:4px">
                                            {!! Icons::svg('edit', 14) !!} Editar abono
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-row">No se encontraron ventas</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @if (!empty($editAbonoSale))
            @php
                $closeQuery = array_filter([
                    'tab' => 'history',
                    'q' => $historySearch !== '' ? $historySearch : null,
                    'desde' => $dateFrom !== '' ? $dateFrom : null,
                    'hasta' => $dateTo !== '' ? $dateTo : null,
                ], fn ($v) => $v !== null && $v !== '');
                $saleTotal = (float) ($editAbonoSale['total'] ?? 0);
                $salePaid = (float) ($editAbonoSale['paid_amount'] ?? 0);
                $saleDebt = (float) ($editAbonoSale['debt_amount'] ?? 0);
                $saleStatus = (string) ($editAbonoSale['payment_status'] ?? 'Pendiente');
            @endphp
            <div class="modal-backdrop">
                <div class="modal" style="max-width:520px">
                    <div class="modal-head">
                        <div>
                            <span class="eyebrow">{{ strtoupper($editAbonoSale['credit_type'] ?: 'CRÉDITO') }} · {{ $editAbonoSale['id'] }}</span>
                            <h2>Editar abono de {{ $editAbonoSale['customer'] }}</h2>
                        </div>
                        <a href="{{ route('sales', $closeQuery) }}" class="modal-close-link">×</a>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px">
                        <div style="padding:12px;border-radius:11px;background:#f8f5fa;border:1px solid #ece4f0;text-align:center">
                            <span style="display:block;font-size:10px;font-weight:800;color:#7a7084;text-transform:uppercase">Total venta</span>
                            <strong style="display:block;font-size:16px;color:#2e2538;margin-top:3px">{{ Icons::money($saleTotal) }}</strong>
                        </div>
                        <div style="padding:12px;border-radius:11px;background:#e7fbf1;border:1px solid #22b07d;text-align:center">
                            <span style="display:block;font-size:10px;font-weight:800;color:#137550;text-transform:uppercase">Total abonado</span>
                            <strong style="display:block;font-size:16px;color:#0b6b46;margin-top:3px">{{ Icons::money($salePaid) }}</strong>
                        </div>
                        <div style="padding:12px;border-radius:11px;background:{{ $saleDebt > 0 ? '#fff0f3' : '#e7fbf1' }};border:1px solid {{ $saleDebt > 0 ? '#e24468' : '#22b07d' }};text-align:center">
                            <span style="display:block;font-size:10px;font-weight:800;color:{{ $saleDebt > 0 ? '#be1e45' : '#137550' }};text-transform:uppercase">Saldo pendiente</span>
                            <strong style="display:block;font-size:16px;color:{{ $saleDebt > 0 ? '#c81d46' : '#0b6b46' }};margin-top:3px">{{ Icons::money($saleDebt) }}</strong>
                        </div>
                    </div>

                    <div style="margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:10px;background:#fcfafd;border:1px solid #eee7f3">
                        <span style="font-size:12px;font-weight:700;color:#5f5668">Estado actual de la cuenta:</span>
                        <span class="{{ $saleStatus === 'Pendiente' ? 'status pending' : 'status paid' }}">
                            {{ $saleStatus === 'Pendiente' ? 'Pendiente' : 'Pago (Paz y salvo)' }}
                        </span>
                    </div>

                    @php
                        $saleAbDraft = session('abono_draft', []);
                        $saleDraftAmt = isset($saleAbDraft['amount']) && (float) $saleAbDraft['amount'] > 0
                            ? number_format((float) $saleAbDraft['amount'], 0, '', '')
                            : '';
                        $saleDraftMode = (string) ($saleAbDraft['mode'] ?? 'add');
                        $saleDraftImg = (string) ($saleAbDraft['image_url'] ?? '');
                    @endphp
                    <form method="POST" action="{{ route('sales.abono') }}" enctype="multipart/form-data" class="form-grid">
                        @csrf
                        <input type="hidden" name="sale_id" value="{{ $editAbonoSale['raw_id'] }}">
                        <input type="hidden" name="q" value="{{ $historySearch }}">
                        <input type="hidden" name="desde" value="{{ $dateFrom }}">
                        <input type="hidden" name="hasta" value="{{ $dateTo }}">
                        <input type="hidden" name="current_image_url" value="{{ $saleDraftImg }}">

                        <div class="full" style="padding:12px;border-radius:11px;background:#faf7fc;border:1.5px dashed #c9b4da">
                            <label style="display:block;font-size:11px;font-weight:800;color:#4d4656;margin-bottom:6px">
                                Subir imagen del comprobante de abono (extrae el valor automáticamente)
                            </label>
                            <div style="display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center">
                                <input type="file" name="abono_image" accept="image/*" style="font-size:11px;padding:7px;background:#fff;border:1px solid #ded9e4;border-radius:8px;width:100%">
                                <button type="submit" name="read_abono_image" value="1" formnovalidate class="btn secondary" style="height:36px;padding:0 12px;font-size:11px;color:var(--purple);border-color:#ebd4e2;background:#fff8fc">
                                    Leer imagen
                                </button>
                            </div>
                            @if ($saleDraftImg !== '')
                                <div style="margin-top:8px;display:flex;align-items:center;gap:10px;padding:6px 10px;background:#fff;border:1px solid #ece4f0;border-radius:8px">
                                    <a href="{{ asset($saleDraftImg) }}" data-lightbox="1" title="Ver comprobante (Esc para cerrar)">
                                        <img src="{{ asset($saleDraftImg) }}" alt="Comprobante abono" style="width:38px;height:38px;object-fit:cover;border-radius:6px;border:1px solid #eee;cursor:zoom-in">
                                    </a>
                                    <span style="font-size:11px;font-weight:700;color:#0f7a50">Imagen de abono lista para guardar</span>
                                </div>
                            @endif
                        </div>

                        <label class="field full">
                            <span class="label-row">¿Qué deseas hacer con el abono?</span>
                            <select name="mode">
                                <option value="add" {{ $saleDraftMode === 'add' ? 'selected' : '' }}>➕ Sumar nuevo abono (y restarlo de la deuda)</option>
                                <option value="subtract" {{ $saleDraftMode === 'subtract' ? 'selected' : '' }}>➖ Restar del abono actual (devolver saldo a deuda)</option>
                                <option value="set_total" {{ $saleDraftMode === 'set_total' ? 'selected' : '' }}>✏️ Editar el valor total abonado directamente</option>
                                <option value="pay_all" {{ $saleDraftMode === 'pay_all' ? 'selected' : '' }}>✅ Pagar todo el saldo pendiente (Dejar Pago / Paz y salvo)</option>
                            </select>
                        </label>

                        <label class="field full">
                            <span class="label-row">Monto del abono ($)</span>
                            <input name="amount" value="{{ $saleDraftAmt }}" placeholder="Escribe el valor o súbelo en imagen..." autocomplete="off" style="font-weight:700;font-size:16px">
                            <small style="font-size:11px;color:#7c7386;margin-top:4px;display:block">
                                Al <strong>sumar un abono</strong>, se suma a lo abonado ({{ Icons::money($salePaid) }}) y se resta automáticamente del saldo pendiente ({{ Icons::money($saleDebt) }}).
                            </small>
                        </label>

                        @if (!empty($editAbonoSale['abonos']))
                            <div class="full" style="margin-top:4px;padding:10px 12px;border-radius:10px;background:#faf8fc;border:1px solid #ede6f2">
                                <span style="display:block;font-size:11px;font-weight:800;color:#6c6276;text-transform:uppercase;margin-bottom:6px">Historial de movimientos</span>
                                <div style="display:flex;flex-direction:column;gap:5px;max-height:110px;overflow-y:auto">
                                    @foreach (array_reverse($editAbonoSale['abonos']) as $ab)
                                        @php $abAmt = (float) ($ab['amount'] ?? 0); @endphp
                                        <div style="display:flex;justify-content:space-between;font-size:12px;color:#41384a">
                                            <span>
                                                {{ $ab['note'] ?? 'Abono' }}
                                                <small style="color:#8b8195">({{ $ab['date'] ?? '' }})</small>
                                                @if (!empty($ab['image_url']))
                                                    · <a href="{{ asset($ab['image_url']) }}" data-lightbox="1" style="color:var(--purple);font-weight:700;text-decoration:underline">Ver imagen</a>
                                                @endif
                                            </span>
                                            <strong style="color:{{ $abAmt < 0 ? '#c81d46' : '#0f7a50' }}">
                                                {{ $abAmt < 0 ? '− ' . Icons::money(abs($abAmt)) : '+ ' . Icons::money($abAmt) }}
                                            </strong>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="full">
                            <div class="form-actions">
                                <a href="{{ route('sales', $closeQuery) }}" class="btn secondary">Cancelar</a>
                                <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar abono</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endsection
