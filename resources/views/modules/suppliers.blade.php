@extends('layouts.app')

@php
    use App\Support\Icons;
@endphp

@section('content')
    <form method="GET" action="{{ route('suppliers') }}" class="toolbar">
        <div class="search-box">
            {!! Icons::svg('search', 19) !!}
            <input name="q" value="{{ $search }}" placeholder="Buscar proveedor o factura...">
        </div>

        <select name="estado">
            <option value="Todos los pagos" {{ $statusFilter === 'Todos los pagos' ? 'selected' : '' }}>Todos los pagos</option>
            <option value="Pendientes" {{ $statusFilter === 'Pendientes' ? 'selected' : '' }}>Pendientes</option>
            <option value="Pagados" {{ $statusFilter === 'Pagados' ? 'selected' : '' }}>Pagados</option>
        </select>

        <button type="submit" class="btn secondary">Filtrar</button>

        <div class="toolbar-spacer"></div>

        <a href="{{ route('suppliers', ['modal' => 'factura']) }}" class="btn primary">
            {!! Icons::svg('plus') !!} Registrar factura
        </a>
    </form>

    <section class="mini-stats">
        <div>
            <span>Por pagar</span>
            <strong>{{ Icons::money($pendingSum) }}</strong>
            <small>{{ $pendingCount }} facturas pendientes</small>
        </div>
        <div>
            <span>Pagado</span>
            <strong>{{ Icons::money($paidSum) }}</strong>
            <small>{{ $paidCount }} facturas pagadas</small>
        </div>
        <div>
            <span>Próximo vencimiento</span>
            <strong>{{ $nextDue }}</strong>
            <small>{{ $pendingCount > 0 ? 'Pendiente de pago' : 'Sin pendientes' }}</small>
        </div>
    </section>

    <section class="panel data-panel">
        <table>
            <thead>
                <tr>
                    <th>PROVEEDOR / CONTACTO</th>
                    <th>FACTURA</th>
                    <th>FECHA</th>
                    <th>TOTAL</th>
                    <th>TIPO Y ESTADO</th>
                    <th>ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $r)
                    @php
                        $isPending = $r['status'] === 'Pendiente';
                        $paidVal = (float) ($r['paid_amount'] ?? 0);
                        $debtVal = (float) ($r['debt_amount'] ?? ($isPending ? $r['amount'] : 0));
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $r['supplier'] }}</strong>
                            <small class="cell-small">{{ $r['contact'] }}</small>
                        </td>
                        <td>{{ $r['invoice'] }}</td>
                        <td>{{ $r['date'] }}</td>
                        <td>
                            <strong>{{ Icons::money($r['amount']) }}</strong>
                            @if ($r['type'] === 'Crédito')
                                <small class="cell-small" style="display:block;color:{{ $debtVal > 0 ? '#c81d46' : '#0f7a50' }};font-weight:700">
                                    Abonado: {{ Icons::money($paidVal) }} · Debe: {{ Icons::money($debtVal) }}
                                </small>
                            @endif
                        </td>
                        <td>
                            <span class="{{ $isPending ? 'status pending' : 'status paid' }}">
                                {{ $r['type'] }} · {{ $r['status'] }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                                <a href="{{ route('suppliers', array_filter(['abonar' => $r['id'], 'q' => $search ?: null, 'estado' => $statusFilter !== 'Todos los pagos' ? $statusFilter : null])) }}" class="text-btn" style="display:inline-flex;align-items:center;gap:4px">
                                    {!! Icons::svg('edit', 14) !!} Editar abono
                                </a>
                                @if ($isPending)
                                    <form method="POST" action="{{ route('suppliers.pay') }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $r['id'] }}">
                                        <button type="submit" class="text-btn">Marcar pagado</button>
                                    </form>
                                @endif
                                <a href="{{ route('suppliers', array_filter(['detalle' => $r['id'], 'q' => $search ?: null, 'estado' => $statusFilter !== 'Todos los pagos' ? $statusFilter : null])) }}" class="text-btn">Ver detalle</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-row">No se encontraron facturas de proveedores</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($openSupplierModal)
        @php
            $draft = $supplierDraft ?? [];
            $draftCredit = (float) ($draft['credit_amount'] ?? 0);
            $draftCash = (float) ($draft['cash_amount'] ?? 0);
            $draftImage = (string) ($draft['image_url'] ?? '');
        @endphp
        <div class="modal-backdrop">
            <div class="modal" style="max-width:680px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">NUEVO REGISTRO</span>
                        <h2>Registrar factura de proveedor</h2>
                    </div>
                    <a href="{{ route('suppliers', ['limpiar_borrador' => 1]) }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('suppliers.save') }}" enctype="multipart/form-data" class="form-grid">
                    @csrf

                    <div class="full" style="padding:12px 14px;border-radius:12px;background:#faf7fc;border:1.5px dashed #c9b4da">
                        <label style="display:block;font-size:12px;font-weight:800;color:#4d4656;margin-bottom:6px">
                            Imagen de la factura (extrae automáticamente todos los datos)
                        </label>
                        <div style="display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center">
                            <input type="file" name="invoice_image" accept="image/*" style="font-size:12px;padding:7px 9px;background:#fff;border:1px solid #ded9e4;border-radius:8px;width:100%">
                            <button type="submit" name="read_supplier_image" value="1" formnovalidate class="btn secondary" style="height:38px;padding:0 14px;font-size:12px;color:var(--purple);border-color:#ebd4e2;background:#fff8fc">
                                Leer imagen y llenar datos
                            </button>
                        </div>
                        <small style="display:block;font-size:11px;color:#817a8d;margin-top:5px">
                            Sube la foto o captura de la factura y presiona <strong>"Leer imagen y llenar datos"</strong> para rellenar Nombre, Teléfono, Documento, Crédito, Contado, Factura y Fechas.
                        </small>

                        @if ($draftImage !== '')
                            <div style="margin-top:10px;display:flex;align-items:center;gap:10px;padding:8px 10px;background:#fff;border:1px solid #ece4f0;border-radius:9px">
                                <a href="{{ asset($draftImage) }}" data-lightbox="1" title="Ver imagen de la factura (Esc para cerrar)">
                                    <img src="{{ asset($draftImage) }}" alt="Factura proveedor" style="width:44px;height:44px;object-fit:cover;border-radius:7px;border:1px solid #eee;cursor:zoom-in">
                                </a>
                                <div style="flex:1;min-width:0">
                                    <strong style="display:block;font-size:12px;color:#2e2538">Imagen cargada en el registro</strong>
                                    <span style="font-size:11px;color:#0f7a50;font-weight:700">Haz clic en la miniatura para ampliarla</span>
                                </div>
                                <button type="submit" name="remove_supplier_image" value="1" formnovalidate title="Quitar imagen" style="border:0;background:none;color:#d35470;font-size:18px;font-weight:800;padding:0 6px;cursor:pointer">×</button>
                            </div>
                        @endif
                    </div>

                    <label class="field">
                        <span class="label-row">Nombre<em>*</em></span>
                        <input name="supplier" list="suppliers-catalog-list" required value="{{ $draft['supplier'] ?? '' }}" placeholder="Ej. Distribuciones La 14">
                        <datalist id="suppliers-catalog-list">
                            @foreach ($suppliersCatalog as $sup)
                                <option value="{{ $sup['name'] }}">{{ $sup['document'] ? 'Doc: ' . $sup['document'] . ' · ' : '' }}{{ $sup['phone'] }}</option>
                            @endforeach
                        </datalist>
                    </label>

                    <label class="field">
                        <span class="label-row">Teléfono</span>
                        <input name="phone" value="{{ $draft['phone'] ?? '' }}" placeholder="Ej. 315 000 0000">
                    </label>

                    <label class="field">
                        <span class="label-row">Documento</span>
                        <input name="document" value="{{ $draft['document'] ?? '' }}" placeholder="NIT o Cédula del proveedor">
                    </label>

                    <label class="field">
                        <span class="label-row">Factura<em>*</em></span>
                        <input name="invoice" required value="{{ $draft['invoice'] ?? '' }}" placeholder="Ej. FV-2919">
                    </label>

                    <label class="field">
                        <span class="label-row">Crédito</span>
                        <input name="credit_amount" value="{{ $draftCredit > 0 ? number_format($draftCredit, 0, '', '') : '' }}" placeholder="$ 0 (Valor a crédito)">
                    </label>

                    <label class="field">
                        <span class="label-row">Contado</span>
                        <input name="cash_amount" value="{{ $draftCash > 0 ? number_format($draftCash, 0, '', '') : '' }}" placeholder="$ 0 (Valor de contado)">
                    </label>

                    <label class="field">
                        <span class="label-row">Fecha<em>*</em></span>
                        <input name="date" type="date" required value="{{ !empty($draft['date']) ? $draft['date'] : $now->toDateString() }}">
                    </label>

                    <label class="field">
                        <span class="label-row">Vencimiento del crédito</span>
                        <input name="due_date" type="date" value="{{ !empty($draft['due_date']) ? $draft['due_date'] : $now->copy()->addMonth()->toDateString() }}">
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('suppliers', ['limpiar_borrador' => 1]) }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Registrar factura</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($detailSupplier)
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">DETALLE DE FACTURA</span>
                        <h2>Factura {{ $detailSupplier['invoice'] }}</h2>
                    </div>
                    <a href="{{ route('suppliers') }}" class="modal-close-link">×</a>
                </div>
                <div class="detail-list">
                    <div class="detail-item"><span>Nombre</span><strong>{{ $detailSupplier['supplier'] }}</strong></div>
                    <div class="detail-item"><span>Teléfono</span><strong>{{ $detailSupplier['phone'] ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Documento</span><strong>{{ $detailSupplier['document'] ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Crédito</span><strong>{{ Icons::money($detailSupplier['credit_amount'] ?? 0) }}</strong></div>
                    <div class="detail-item"><span>Contado</span><strong>{{ Icons::money($detailSupplier['cash_amount'] ?? 0) }}</strong></div>
                    <div class="detail-item"><span>Factura</span><strong>{{ $detailSupplier['invoice'] }}</strong></div>
                    <div class="detail-item"><span>Fecha</span><strong>{{ $detailSupplier['date'] }}</strong></div>
                    <div class="detail-item"><span>Vencimiento del crédito</span><strong>{{ $detailSupplier['due_date'] }}</strong></div>
                    <div class="detail-item"><span>Modalidad y estado</span><strong>{{ $detailSupplier['type'] }} · {{ $detailSupplier['status'] }}</strong></div>
                    <div class="detail-item"><span>Valor total</span><strong>{{ Icons::money($detailSupplier['amount']) }}</strong></div>

                    @if (!empty($detailSupplier['image_url']))
                        <div style="margin-top:8px;padding:10px;border-radius:10px;background:#faf7fc;border:1px solid #ece4f0;display:flex;align-items:center;justify-content:space-between;gap:12px">
                            <span style="font-size:12px;font-weight:700;color:#4d4656">Imagen de la factura</span>
                            <a href="{{ asset($detailSupplier['image_url']) }}" data-lightbox="1" class="btn secondary" style="height:34px;padding:0 12px;font-size:12px">
                                Ver imagen
                            </a>
                        </div>
                    @endif

                    <div class="form-actions">
                        <a href="{{ route('suppliers') }}" class="btn primary">Cerrar</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if (!empty($editAbonoSupplier))
        @php
            $abDraft = session('supplier_abono_draft', []);
            $supTotal = (float) ($editAbonoSupplier['amount'] ?? 0);
            $supPaid = (float) ($editAbonoSupplier['paid_amount'] ?? 0);
            $supDebt = (float) ($editAbonoSupplier['debt_amount'] ?? 0);
            $supStatus = (string) ($editAbonoSupplier['status'] ?? 'Pendiente');
            $draftAmount = isset($abDraft['amount']) && (float) $abDraft['amount'] > 0
                ? number_format((float) $abDraft['amount'], 0, '', '')
                : '';
            $draftMode = (string) ($abDraft['mode'] ?? 'add');
            $draftImg = (string) ($abDraft['image_url'] ?? '');
            $closeSupQuery = array_filter([
                'q' => $search !== '' ? $search : null,
                'estado' => $statusFilter !== 'Todos los pagos' ? $statusFilter : null,
            ]);
        @endphp
        <div class="modal-backdrop">
            <div class="modal" style="max-width:560px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">ABONOS A PROVEEDOR · FACTURA {{ $editAbonoSupplier['invoice'] }}</span>
                        <h2>Editar abono — {{ $editAbonoSupplier['supplier'] }}</h2>
                    </div>
                    <a href="{{ route('suppliers', $closeSupQuery) }}" class="modal-close-link">×</a>
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px">
                    <div style="padding:12px;border-radius:11px;background:#f8f5fa;border:1px solid #ece4f0;text-align:center">
                        <span style="display:block;font-size:10px;font-weight:800;color:#7a7084;text-transform:uppercase">Total factura</span>
                        <strong style="display:block;font-size:16px;color:#2e2538;margin-top:3px">{{ Icons::money($supTotal) }}</strong>
                    </div>
                    <div style="padding:12px;border-radius:11px;background:#e7fbf1;border:1px solid #22b07d;text-align:center">
                        <span style="display:block;font-size:10px;font-weight:800;color:#137550;text-transform:uppercase">Abonado (Suma)</span>
                        <strong style="display:block;font-size:16px;color:#0b6b46;margin-top:3px">{{ Icons::money($supPaid) }}</strong>
                    </div>
                    <div style="padding:12px;border-radius:11px;background:{{ $supDebt > 0 ? '#fff0f3' : '#e7fbf1' }};border:1px solid {{ $supDebt > 0 ? '#e24468' : '#22b07d' }};text-align:center">
                        <span style="display:block;font-size:10px;font-weight:800;color:{{ $supDebt > 0 ? '#be1e45' : '#137550' }};text-transform:uppercase">Saldo que se debe</span>
                        <strong style="display:block;font-size:16px;color:{{ $supDebt > 0 ? '#c81d46' : '#0b6b46' }};margin-top:3px">{{ Icons::money($supDebt) }}</strong>
                    </div>
                </div>

                <form method="POST" action="{{ route('suppliers.abono') }}" enctype="multipart/form-data" class="form-grid">
                    @csrf
                    <input type="hidden" name="id" value="{{ $editAbonoSupplier['id'] }}">
                    <input type="hidden" name="q" value="{{ $search }}">
                    <input type="hidden" name="estado" value="{{ $statusFilter }}">
                    <input type="hidden" name="current_image_url" value="{{ $draftImg }}">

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
                        @if ($draftImg !== '')
                            <div style="margin-top:8px;display:flex;align-items:center;gap:10px;padding:6px 10px;background:#fff;border:1px solid #ece4f0;border-radius:8px">
                                <a href="{{ asset($draftImg) }}" data-lightbox="1" title="Ver comprobante (Esc para cerrar)">
                                    <img src="{{ asset($draftImg) }}" alt="Comprobante abono" style="width:38px;height:38px;object-fit:cover;border-radius:6px;border:1px solid #eee;cursor:zoom-in">
                                </a>
                                <span style="font-size:11px;font-weight:700;color:#0f7a50">Imagen de abono lista para guardar</span>
                            </div>
                        @endif
                    </div>

                    <label class="field full">
                        <span class="label-row">Operación a realizar</span>
                        <select name="mode">
                            <option value="add" {{ $draftMode === 'add' ? 'selected' : '' }}>➕ Sumar nuevo abono (y restarlo de la deuda)</option>
                            <option value="subtract" {{ $draftMode === 'subtract' ? 'selected' : '' }}>➖ Restar del abono actual (devolver saldo a deuda)</option>
                            <option value="set_total" {{ $draftMode === 'set_total' ? 'selected' : '' }}>✏️ Editar el valor total abonado directamente</option>
                            <option value="pay_all" {{ $draftMode === 'pay_all' ? 'selected' : '' }}>✅ Pagar todo el saldo pendiente (Dejar Pagado)</option>
                        </select>
                    </label>

                    <label class="field full">
                        <span class="label-row">Valor del abono ($)</span>
                        <input name="amount" value="{{ $draftAmount }}" placeholder="Escribe el valor o súbelo en imagen..." autocomplete="off" style="font-weight:700;font-size:16px">
                        <small style="font-size:11px;color:#7c7386;margin-top:4px;display:block">
                            Al <strong>sumar un abono</strong>, se suma a lo abonado ({{ Icons::money($supPaid) }}) y se resta automáticamente de la deuda ({{ Icons::money($supDebt) }}).
                        </small>
                    </label>

                    @if (!empty($editAbonoSupplier['abonos']))
                        <div class="full" style="padding:10px 12px;border-radius:10px;background:#faf8fc;border:1px solid #ede6f2">
                            <span style="display:block;font-size:11px;font-weight:800;color:#6c6276;text-transform:uppercase;margin-bottom:6px">Historial de abonos</span>
                            <div style="display:flex;flex-direction:column;gap:6px;max-height:120px;overflow-y:auto">
                                @foreach (array_reverse($editAbonoSupplier['abonos']) as $ab)
                                    @php $abAmt = (float) ($ab['amount'] ?? 0); @endphp
                                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#41384a">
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
                            <a href="{{ route('suppliers', $closeSupQuery) }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar abono</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
