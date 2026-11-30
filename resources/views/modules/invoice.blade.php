@php
    use App\Support\Icons;
    $isCredit = !empty($sale['is_credit']);
    $creditType = (string) ($sale['credit_type'] ?? '');
    $isCrediContado = $isCredit && $creditType === 'Credi-contado';
    $isPureCredit = $isCredit && $creditType === 'Crédito';
    $paidAmount = (float) ($sale['paid_amount'] ?? 0);
    $debtAmount = (float) ($sale['debt_amount'] ?? 0);
    $status = (string) ($sale['payment_status'] ?? 'Pago');

    if ($isCrediContado) {
        $baseMethodLabel = 'Credi-contado';
    } elseif ($isPureCredit) {
        $baseMethodLabel = 'Crédito';
    } else {
        $baseMethodLabel = $sale['raw_method'] ?? $sale['method'];
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura {{ $sale['id'] }} — {{ $businessName }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5eff8;
            color: #231b2c;
            padding: 24px 16px;
        }
        .invoice-actions {
            max-width: 540px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #ded5e5;
            background: #fff;
            color: #362c42;
        }
        .btn-action.primary {
            background: #e5006c;
            border-color: #e5006c;
            color: #fff;
        }
        .invoice-sheet {
            max-width: 540px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            padding: 28px 26px;
            box-shadow: 0 12px 34px rgba(45, 22, 65, 0.1);
            border: 1px solid #ece3f2;
        }
        .invoice-header {
            text-align: center;
            border-bottom: 2px dashed #dfd4e8;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }
        .invoice-logo {
            max-height: 78px;
            width: auto;
            margin-bottom: 8px;
        }
        .business-name {
            font-size: 22px;
            font-weight: 800;
            color: #3b1754;
            letter-spacing: -0.3px;
        }
        .owner-line {
            font-size: 14px;
            font-weight: 700;
            color: #d60f6a;
            margin-top: 3px;
        }
        .location-line {
            font-size: 12px;
            color: #6f6579;
            margin-top: 2px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 16px;
            font-size: 13px;
            padding-bottom: 14px;
            margin-bottom: 16px;
            border-bottom: 1px solid #eee7f4;
        }
        .meta-box span {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #7e7389;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .meta-box strong {
            display: block;
            font-size: 14px;
            color: #241b2e;
            margin-top: 2px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .items-table th {
            text-align: left;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #746980;
            padding: 8px 6px;
            border-bottom: 2px solid #e9e0f0;
        }
        .items-table th.num,
        .items-table td.num {
            text-align: right;
        }
        .items-table th.center,
        .items-table td.center {
            text-align: center;
        }
        .items-table td {
            padding: 10px 6px;
            font-size: 13px;
            border-bottom: 1px solid #f2ecf7;
            color: #2b2135;
        }
        .items-table td strong {
            display: block;
            font-weight: 700;
        }
        .items-table td small {
            color: #887d93;
            font-size: 11px;
        }
        .totals-section {
            border-top: 2px dashed #dfd4e8;
            padding-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }
        .total-row.grand {
            font-size: 19px;
            font-weight: 800;
            color: #2a143b;
            padding: 8px 0 4px;
        }
        .credit-summary {
            margin-top: 12px;
            padding: 14px;
            border-radius: 12px;
            background: #fdf9ff;
            border: 1.5px solid #e5d4f0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .credit-summary-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b2b8a;
            border-bottom: 1px solid #ece0f4;
            padding-bottom: 6px;
        }
        .credit-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }
        .credit-row.paid strong {
            color: #0d7a50;
            font-size: 16px;
        }
        .credit-row.debt strong {
            color: #c81d46;
            font-size: 17px;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .status-badge.pending {
            background: #ffe8ee;
            color: #c81d46;
        }
        .status-badge.paid {
            background: #e4fbf0;
            color: #0d7a50;
        }
        .invoice-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #766c82;
            border-top: 1px dashed #e5dbed;
            padding-top: 14px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .invoice-actions {
                display: none !important;
            }
            .invoice-sheet {
                box-shadow: none;
                border: 0;
                max-width: 100%;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-actions">
        <a href="{{ url()->previous() ?: route('sales') }}" class="btn-action">← Volver a ventas (Esc)</a>
        <button type="button" onclick="window.print()" class="btn-action primary">🖨️ Imprimir factura</button>
    </div>

    <div class="invoice-sheet">
        <div class="invoice-header">
            <img src="{{ asset('Logo festivo Mariangel Todo Fiestas.png') }}" alt="{{ $businessName }}" class="invoice-logo">
            <div class="business-name">{{ $businessName }}</div>
            <div class="owner-line">Nit. 60266398-6</div>
            <div class="location-line">{{ $location }}</div>
        </div>

        <div class="meta-grid">
            <div class="meta-box">
                <span>Factura N.º</span>
                <strong>{{ $sale['id'] }}</strong>
            </div>
            <div class="meta-box" style="text-align:right">
                <span>Fecha y Hora</span>
                <strong>{{ $sale['full_date'] }} · {{ $sale['time'] }}</strong>
            </div>
            <div class="meta-box">
                <span>Cliente</span>
                <strong>{{ $sale['customer'] }}</strong>
                @if (!empty($sale['customer_document']))
                    <small style="font-size:11px;color:#746980">C.C. {{ $sale['customer_document'] }}</small>
                @endif
            </div>
            <div class="meta-box" style="text-align:right">
                <span>Método de pago</span>
                <strong>{{ $baseMethodLabel }}</strong>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="center">Cant.</th>
                    <th class="num">Costo unit.</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sale['items'] as $item)
                    <tr>
                        <td>
                            <strong>{{ $item['name'] }}</strong>
                            @if (!empty($item['code']))
                                <small>Cód: {{ $item['code'] }}</small>
                            @endif
                        </td>
                        <td class="center">{{ $item['qty'] }}</td>
                        <td class="num">{{ Icons::money($item['price']) }}</td>
                        <td class="num"><strong>{{ Icons::money($item['subtotal']) }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;color:#887d93">Detalle de venta general</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="totals-section">
            @if (($sale['discount'] ?? 0) > 0)
                <div class="total-row">
                    <span>Subtotal</span>
                    <strong>{{ Icons::money($sale['subtotal']) }}</strong>
                </div>
                <div class="total-row">
                    <span>Descuento</span>
                    <strong>− {{ Icons::money($sale['discount']) }}</strong>
                </div>
            @endif

            <div class="total-row grand">
                <span>TOTAL FACTURA</span>
                <strong>{{ Icons::money($sale['total']) }}</strong>
            </div>

            @if ($isCrediContado)
                <div class="credit-summary">
                    <div class="credit-summary-title">Detalle de pago · Credi-contado</div>
                    <div class="credit-row paid">
                        <span>Monto abonado (Contado / Abonos):</span>
                        <strong>{{ Icons::money($paidAmount) }}</strong>
                    </div>
                    <div class="credit-row debt">
                        <span>Saldo que queda debiendo el cliente:</span>
                        <strong>{{ Icons::money($debtAmount) }}</strong>
                    </div>
                    <div class="credit-row">
                        <span>Estado de la cuenta:</span>
                        <span class="status-badge {{ $status === 'Pendiente' ? 'pending' : 'paid' }}">
                            {{ $status === 'Pendiente' ? 'Pendiente' : 'Pago (Paz y salvo)' }}
                        </span>
                    </div>
                </div>
            @elseif ($isPureCredit)
                <div class="credit-summary">
                    <div class="credit-summary-title">Detalle de venta a Crédito</div>
                    @if ($paidAmount > 0)
                        <div class="credit-row paid">
                            <span>Total abonado a la fecha:</span>
                            <strong>{{ Icons::money($paidAmount) }}</strong>
                        </div>
                    @endif
                    <div class="credit-row debt">
                        <span>Cuánto quedó debiendo el cliente:</span>
                        <strong>{{ Icons::money($debtAmount) }}</strong>
                    </div>
                    <div class="credit-row">
                        <span>Estado de la cuenta:</span>
                        <span class="status-badge {{ $status === 'Pendiente' ? 'pending' : 'paid' }}">
                            {{ $status === 'Pendiente' ? 'Pendiente' : 'Pago (Paz y salvo)' }}
                        </span>
                    </div>
                </div>
            @endif
        </div>

        <div class="invoice-footer">
            <strong>¡Gracias por tu compra en {{ $businessName }}!</strong>
            <p style="margin-top:3px">Atendido por: {{ $ownerName }}</p>
        </div>
    </div>

    <script>
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
                window.location.href = @json(url()->previous() ?: route('sales'));
            }
        });
        @if (!empty($autoPrint))
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 250);
        });
        @endif
    </script>
</body>
</html>
