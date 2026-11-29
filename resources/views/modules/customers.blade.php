@extends('layouts.app')

@php
    use App\Support\Icons;
@endphp

@section('content')
    <form method="GET" action="{{ route('customers') }}" class="toolbar">
        <div class="search-box">
            {!! Icons::svg('search', 19) !!}
            <input name="q" value="{{ $search }}" placeholder="Buscar por nombre, cédula o teléfono...">
        </div>
        <button type="submit" class="btn secondary">Buscar</button>
        @if ($search !== '')
            <a href="{{ route('customers') }}" class="text-btn">Limpiar</a>
        @endif
        <div class="toolbar-spacer"></div>
        <a href="{{ route('customers', ['modal' => 'cliente']) }}" class="btn primary">
            {!! Icons::svg('plus') !!} Nuevo cliente
        </a>
    </form>

    <section class="panel data-panel">
        <div class="table-summary">
            <div>
                <strong>{{ count($customers) }} registros</strong>
                <span>Información sincronizada con la base de datos</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>NOMBRE</th>
                    <th>CÉDULA</th>
                    <th>TELÉFONO</th>
                    <th>ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr>
                        <td><strong>{{ $c['name'] }}</strong></td>
                        <td>{{ $c['document'] ?: '—' }}</td>
                        <td>{{ $c['phone'] ?: '—' }}</td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('customers', ['editar' => $c['id']]) }}" aria-label="Editar {{ $c['name'] }}">
                                    {!! Icons::svg('edit', 17) !!}
                                </a>
                                <form method="POST" action="{{ route('customers.delete') }}">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $c['id'] }}">
                                    <button type="submit" aria-label="Eliminar {{ $c['name'] }}">
                                        {!! Icons::svg('trash', 17) !!}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-row">No se encontraron clientes registrados</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($openCustomerModal)
        @php $isEdit = $editCustomer !== null; @endphp
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">{{ $isEdit ? 'EDITAR REGISTRO' : 'NUEVO REGISTRO' }}</span>
                        <h2>{{ $isEdit ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
                    </div>
                    <a href="{{ route('customers') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('customers.save') }}" class="form-grid">
                    @csrf
                    <input type="hidden" name="id" value="{{ $editCustomer['id'] ?? '' }}">

                    <label class="field full">
                        <span class="label-row">Nombre completo<em>*</em></span>
                        <input name="name" required value="{{ $editCustomer['name'] ?? '' }}" placeholder="Nombre y apellidos">
                    </label>

                    <label class="field">
                        <span class="label-row">Cédula<em>*</em></span>
                        <input name="document" required value="{{ $editCustomer['document'] ?? '' }}" placeholder="Número de cédula">
                    </label>

                    <label class="field">Teléfono
                        <input name="phone" value="{{ $editCustomer['phone'] ?? '' }}" placeholder="Ej. 315 000 0000">
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('customers') }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar cliente</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
