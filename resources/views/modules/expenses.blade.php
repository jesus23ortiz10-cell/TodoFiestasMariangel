@extends('layouts.app')

@php
    use App\Support\Icons;
@endphp

@section('content')
    <section class="mini-stats expense-stats">
        <div>
            <span>Gastos de hoy</span>
            <strong>{{ Icons::money($todaySum) }}</strong>
            <small>{{ $todayCount }} {{ $todayCount === 1 ? 'registro' : 'registros' }}</small>
        </div>
        <div>
            <span>Gastos de {{ $fullMonth }}</span>
            <strong>{{ Icons::money($monthSum) }}</strong>
            <small>{{ $monthCount }} registros</small>
        </div>
        <a href="{{ route('expenses', ['modal' => 'gasto']) }}" class="btn primary">
            {!! Icons::svg('plus') !!} Registrar gasto
        </a>
    </section>

    <form method="GET" action="{{ route('expenses') }}" class="toolbar">
        <div class="search-box">
            {!! Icons::svg('search', 19) !!}
            <input name="q" value="{{ $search }}" placeholder="Buscar gasto...">
        </div>

        <div class="date-range">
            {!! Icons::svg('calendar', 18) !!} {{ $datePill }}
        </div>

        <select name="concepto">
            <option value="Todos los conceptos" {{ $concept === 'Todos los conceptos' ? 'selected' : '' }}>Todos los conceptos</option>
            @foreach ($concepts as $c)
                <option value="{{ $c }}" {{ $concept === $c ? 'selected' : '' }}>{{ $c }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn secondary">Filtrar</button>
    </form>

    <section class="panel data-panel">
        <div class="table-summary">
            <div>
                <strong>{{ count($expenses) }} registros</strong>
                <span>Información actualizada</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>FECHA</th>
                    <th>CONCEPTO</th>
                    <th>DESCRIPCIÓN</th>
                    <th>REGISTRADO POR</th>
                    <th>TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($expenses as $r)
                    <tr>
                        <td><strong>{{ $r['date'] }}</strong></td>
                        <td>{{ $r['concept'] }}</td>
                        <td>{{ $r['description'] ?: '—' }}</td>
                        <td>{{ $r['user_name'] }}</td>
                        <td><strong>{{ Icons::money($r['total']) }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-row">No se encontraron gastos registrados</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($openExpenseModal)
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">NUEVO REGISTRO</span>
                        <h2>Registrar gasto</h2>
                    </div>
                    <a href="{{ route('expenses') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('expenses.save') }}" class="form-grid">
                    @csrf
                    <label class="field">
                        <span class="label-row">Fecha<em>*</em></span>
                        <input name="date" type="date" required value="{{ $now->toDateString() }}">
                    </label>

                    <label class="field">
                        <span class="label-row">Concepto<em>*</em></span>
                        <input name="concept" list="expense-concepts-list" required placeholder="Ej. Servicios, Arriendo...">
                        <datalist id="expense-concepts-list">
                            @foreach ($concepts as $c)
                                <option value="{{ $c }}"></option>
                            @endforeach
                        </datalist>
                    </label>

                    <label class="field full">
                        <span class="label-row">Monto<em>*</em></span>
                        <input name="total" required placeholder="$ 0">
                    </label>

                    <label class="field full">Descripción
                        <textarea name="description" placeholder="Escribe una descripción breve del gasto..."></textarea>
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('expenses') }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar gasto</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
