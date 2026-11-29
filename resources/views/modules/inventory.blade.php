@extends('layouts.app')

@php
    use App\Support\Icons;
    $minDefault = (int) ($settings['default_min_stock'] ?? 10);
@endphp

@section('content')
    <form method="GET" action="{{ route('inventory') }}" class="toolbar inventory-toolbar">
        <div class="search-box">
            {!! Icons::svg('search', 19) !!}
            <input name="q" value="{{ $search }}" placeholder="Buscar por nombre o código de barras...">
        </div>

        <div class="category-filter-group">
            <select name="categoria">
                <option value="Todas las categorías" {{ $category === 'Todas las categorías' ? 'selected' : '' }}>Todas las categorías</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>

            <a href="{{ route('inventory', ['modal' => 'categoria']) }}" class="btn secondary add-category-btn" title="Añadir nueva categoría">
                {!! Icons::svg('plus', 13) !!} Categoría
            </a>
        </div>

        <select name="stock">
            <option value="Todo el stock" {{ $stockFilter === 'Todo el stock' ? 'selected' : '' }}>Todo el stock</option>
            <option value="Stock bajo" {{ $stockFilter === 'Stock bajo' ? 'selected' : '' }}>Stock bajo</option>
        </select>

        <button type="submit" class="btn secondary">Filtrar</button>
        @if ($search !== '' || $category !== 'Todas las categorías' || $stockFilter !== 'Todo el stock')
            <a href="{{ route('inventory') }}" class="text-btn">Limpiar</a>
        @endif

        <div class="toolbar-spacer"></div>

        <a href="{{ route('inventory', ['modal' => 'producto']) }}" class="btn primary">
            {!! Icons::svg('plus') !!} Agregar producto
        </a>
    </form>

    <section class="panel data-panel">
        <div class="table-summary">
            <div>
                <strong>{{ $filteredCount }} productos</strong>
                <span>Mostrando {{ count($products) }} de {{ $filteredCount }} productos</span>
            </div>
            <span class="low-alert">{{ count($lowStockProducts) }} con stock bajo</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>CÓDIGO DE BARRAS</th>
                    <th>PRODUCTO</th>
                    <th>CATEGORÍA</th>
                    <th>PRECIO</th>
                    <th>STOCK</th>
                    <th>ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php
                        $threshold = (int) ($p['min_stock'] ?? 0) > 0 ? (int) $p['min_stock'] : $minDefault;
                        $isLow = (int) $p['stock'] < $threshold;
                    @endphp
                    <tr>
                        <td class="barcode">{!! Icons::svg('scan', 17) !!}{{ $p['code'] }}</td>
                        <td><strong>{{ $p['name'] }}</strong></td>
                        <td><span class="category-tag">{{ $p['category'] }}</span></td>
                        <td><strong>{{ Icons::money($p['price']) }}</strong></td>
                        <td>
                            <span class="{{ $isLow ? 'stock low' : 'stock' }}">
                                {{ $p['stock'] }}{{ $isLow ? ' · Bajo' : '' }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('inventory', ['editar' => $p['id'], 'q' => $search, 'categoria' => $category, 'stock' => $stockFilter, 'pagina' => $pageNum]) }}" aria-label="Editar {{ $p['name'] }}">
                                    {!! Icons::svg('edit', 17) !!}
                                </a>
                                <form method="POST" action="{{ route('inventory.delete') }}">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $p['id'] }}">
                                    <button type="submit" aria-label="Eliminar {{ $p['name'] }}">
                                        {!! Icons::svg('trash', 17) !!}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-row">No se encontraron productos con esos filtros</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination">
            <span>Filas por página: {{ $pageSize }}</span>
            <a class="{{ $pageNum <= 1 ? 'disabled' : '' }}" href="{{ route('inventory', ['q' => $search, 'categoria' => $category, 'stock' => $stockFilter, 'pagina' => max(1, $pageNum - 1)]) }}">‹</a>
            @for ($i = 1; $i <= $totalPages; $i++)
                @if ($i === $pageNum)
                    <b>{{ $i }}</b>
                @else
                    <a href="{{ route('inventory', ['q' => $search, 'categoria' => $category, 'stock' => $stockFilter, 'pagina' => $i]) }}">{{ $i }}</a>
                @endif
            @endfor
            <a class="{{ $pageNum >= $totalPages ? 'disabled' : '' }}" href="{{ route('inventory', ['q' => $search, 'categoria' => $category, 'stock' => $stockFilter, 'pagina' => min($totalPages, $pageNum + 1)]) }}">›</a>
        </div>
    </section>

    @if ($openCategoryModal)
        <div class="modal-backdrop">
            <div class="modal" style="width:520px">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">CATEGORÍAS DE INVENTARIO</span>
                        <h2>Añadir nueva categoría</h2>
                    </div>
                    <a href="{{ route('inventory') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('inventory.category.save') }}" class="form-grid">
                    @csrf
                    <label class="field full">
                        <span class="label-row">Nombre de la categoría<em>*</em></span>
                        <input name="name" required autofocus placeholder="Ej. Piñatas, Dulcería, Hora loca...">
                    </label>

                    <label class="field full">Descripción (opcional)
                        <textarea name="description" placeholder="Escribe una breve descripción de esta categoría..."></textarea>
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('inventory') }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar categoría</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($openProductModal)
        @php
            $isEdit = $editProduct !== null;
            $codeVal = $scannedCode !== '' ? $scannedCode : ($editProduct['code'] ?? '');
            $focusBarcode = ($scanMode || $codeVal === '');
        @endphp
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">{{ $isEdit ? 'EDITAR REGISTRO' : 'NUEVO REGISTRO' }}</span>
                        <h2>{{ $isEdit ? 'Editar producto' : 'Agregar producto' }}</h2>
                    </div>
                    <a href="{{ route('inventory') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('inventory.save') }}" class="form-grid">
                    @csrf
                    @if ($focusBarcode)
                        <button type="submit" name="scan_lookup" value="1" formnovalidate aria-hidden="true" tabindex="-1" style="position:absolute;width:0;height:0;padding:0;border:0;overflow:hidden"></button>
                    @endif
                    <input type="hidden" name="id" value="{{ $editProduct['id'] ?? '' }}">

                    <div class="scanner-field full {{ $scanMode ? 'scanning' : '' }}">
                        <label class="field">
                            <span class="label-row">Código de barras<em>*</em></span>
                            <input
                                name="code"
                                required
                                value="{{ $codeVal }}"
                                placeholder="{{ $scanMode ? 'Esperando lectura del lector de código de barras...' : 'Pasa el producto por el lector o escribe el código' }}"
                                autocomplete="off"
                                {{ $focusBarcode ? 'autofocus' : '' }}
                            >
                        </label>
                        <button type="submit" name="scan_lookup" value="1" formnovalidate>
                            {!! Icons::svg('scan') !!} Leer código
                        </button>
                        <small>
                            @if ($scanMode)
                                Modo lectura activo: escanea el código de barras con tu lector para capturarlo automáticamente.
                            @elseif ($scannedCode !== '')
                                Código capturado correctamente ({{ $scannedCode }}). Completa los datos del producto abajo.
                            @else
                                Usa tu lector de código de barras o haz clic en "Leer código" para activar la lectura.
                            @endif
                        </small>
                    </div>

                    <label class="field">
                        <span class="label-row">Nombre del producto<em>*</em></span>
                        <input name="name" required value="{{ $editProduct['name'] ?? '' }}" placeholder="Ej. Globo metalizado estrella" {{ !$focusBarcode ? 'autofocus' : '' }}>
                    </label>

                    <label class="field">
                        <span class="label-row">Categoría<em>*</em></span>
                        <select name="category" required>
                            @forelse ($categories as $cat)
                                <option value="{{ $cat }}" {{ ($editProduct['category'] ?? ($category !== 'Todas las categorías' ? $category : '')) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @empty
                                <option value="General">General</option>
                            @endforelse
                        </select>
                    </label>

                    <label class="field">
                        <span class="label-row">Precio de venta<em>*</em></span>
                        <input name="price" required value="{{ $editProduct['price'] ?? '' }}" placeholder="$ 0">
                    </label>

                    <label class="field">
                        <span class="label-row">Stock<em>*</em></span>
                        <input name="stock" type="number" min="0" required value="{{ $editProduct['stock'] ?? '' }}" placeholder="0">
                    </label>

                    <label class="field">
                        <span class="label-row">Stock mínimo</span>
                        <input name="min_stock" type="number" min="0" value="{{ $editProduct['min_stock'] ?? 5 }}" placeholder="5">
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('inventory') }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar producto</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
