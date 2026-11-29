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
                    @php $isPending = $r['status'] === 'Pendiente'; @endphp
                    <tr>
                        <td>
                            <strong>{{ $r['supplier'] }}</strong>
                            <small class="cell-small">{{ $r['contact'] }}</small>
                        </td>
                        <td>{{ $r['invoice'] }}</td>
                        <td>{{ $r['date'] }}</td>
                        <td><strong>{{ Icons::money($r['amount']) }}</strong></td>
                        <td>
                            <span class="{{ $isPending ? 'status pending' : 'status paid' }}">
                                {{ $r['type'] }} · {{ $r['status'] }}
                            </span>
                        </td>
                        <td>
                            @if ($isPending)
                                <form method="POST" action="{{ route('suppliers.pay') }}" style="display:inline;margin-right:8px">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $r['id'] }}">
                                    <button type="submit" class="text-btn">Marcar pagado</button>
                                </form>
                            @endif
                            <a href="{{ route('suppliers', ['detalle' => $r['id']]) }}" class="text-btn">Ver detalle</a>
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
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">NUEVO REGISTRO</span>
                        <h2>Registrar factura de proveedor</h2>
                    </div>
                    <a href="{{ route('suppliers') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('suppliers.save') }}" class="form-grid">
                    @csrf
                    <label class="field">
                        <span class="label-row">Proveedor<em>*</em></span>
                        <input name="supplier" list="suppliers-catalog-list" required placeholder="Ej. Distribuciones La 14">
                        <datalist id="suppliers-catalog-list">
                            @foreach ($suppliersCatalog as $sup)
                                <option value="{{ $sup['name'] }}">{{ $sup['phone'] }}</option>
                            @endforeach
                        </datalist>
                    </label>

                    <label class="field">Teléfono del proveedor
                        <input name="phone" placeholder="Ej. 315 000 0000">
                    </label>

                    <label class="field">Correo del proveedor
                        <input name="email" type="email" placeholder="Ej. ventas@proveedor.com">
                    </label>

                    <label class="field">Dirección del proveedor
                        <input name="address" placeholder="Ciudad o dirección">
                    </label>

                    <label class="field">
                        <span class="label-row">Número de factura<em>*</em></span>
                        <input name="invoice" required placeholder="Ej. FV-2919">
                    </label>

                    <label class="field">
                        <span class="label-row">Fecha<em>*</em></span>
                        <input name="date" type="date" required value="{{ $now->toDateString() }}">
                    </label>

                    <label class="field">
                        <span class="label-row">Forma de pago<em>*</em></span>
                        <select name="type" required>
                            <option value="Crédito">Crédito</option>
                            <option value="Contado">Contado</option>
                        </select>
                    </label>

                    <label class="field">Fecha de vencimiento
                        <input name="due_date" type="date" value="{{ $now->copy()->addMonth()->toDateString() }}">
                    </label>

                    <label class="field">
                        <span class="label-row">Valor total<em>*</em></span>
                        <input name="amount" required placeholder="$ 0">
                    </label>

                    <label class="field">Observación
                        <input name="observation" placeholder="Detalle adicional (opcional)">
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('suppliers') }}" class="btn secondary">Cancelar</a>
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
                    <div class="detail-item"><span>Proveedor</span><strong>{{ $detailSupplier['supplier'] }}</strong></div>
                    <div class="detail-item"><span>Teléfono</span><strong>{{ $detailSupplier['phone'] ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Correo</span><strong>{{ $detailSupplier['email'] ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Dirección</span><strong>{{ $detailSupplier['address'] ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Fecha de emisión</span><strong>{{ $detailSupplier['date'] }}</strong></div>
                    <div class="detail-item"><span>Vencimiento</span><strong>{{ $detailSupplier['due_date'] }}</strong></div>
                    <div class="detail-item"><span>Modalidad y estado</span><strong>{{ $detailSupplier['type'] }} · {{ $detailSupplier['status'] }}</strong></div>
                    <div class="detail-item"><span>Valor factura</span><strong>{{ Icons::money($detailSupplier['amount']) }}</strong></div>
                    <div class="form-actions">
                        <a href="{{ route('suppliers') }}" class="btn primary">Cerrar</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
