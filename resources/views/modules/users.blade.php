@extends('layouts.app')

@php
    use App\Support\Icons;
@endphp

@section('content')
    <form method="GET" action="{{ route('users') }}" class="toolbar">
        <div class="search-box">
            {!! Icons::svg('search', 19) !!}
            <input name="q" value="{{ $search }}" placeholder="Buscar por nombre o correo...">
        </div>

        <select name="rol">
            <option value="Todos los roles" {{ $roleFilter === 'Todos los roles' ? 'selected' : '' }}>Todos los roles</option>
            <option value="Administrador" {{ $roleFilter === 'Administrador' ? 'selected' : '' }}>Administrador</option>
            <option value="Empleado" {{ $roleFilter === 'Empleado' ? 'selected' : '' }}>Empleado</option>
        </select>

        <button type="submit" class="btn secondary">Filtrar</button>

        <div class="toolbar-spacer"></div>

        <a href="{{ route('users', ['modal' => 'usuario']) }}" class="btn primary">
            {!! Icons::svg('plus') !!} Crear usuario
        </a>
    </form>

    <section class="panel users-panel">
        <div class="table-summary">
            <div>
                <strong>Usuarios del sistema</strong>
                <span>{{ count($users) }} usuarios en base de datos</span>
            </div>
        </div>

        @forelse ($users as $i => $u)
            <div class="user-row">
                <div class="user-avatar ua{{ $i % 3 }}">{{ Icons::initials($u['name']) }}</div>
                <div>
                    <strong>{{ $u['name'] }}</strong>
                    <span>{{ $u['email'] }}</span>
                </div>
                <span class="role-tag">{{ $u['role'] }}</span>
                <span class="status paid">● Activo</span>
                <div class="row-actions">
                    <a href="{{ route('users', ['editar' => $u['id']]) }}" aria-label="Editar {{ $u['name'] }}">
                        {!! Icons::svg('edit', 17) !!}
                    </a>
                    <form method="POST" action="{{ route('users.delete') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $u['id'] }}">
                        <button type="submit" aria-label="Eliminar {{ $u['name'] }}">
                            {!! Icons::svg('trash', 17) !!}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty-row">No se encontraron usuarios</div>
        @endforelse
    </section>

    @if ($openUserModal)
        @php $isEdit = $editUser !== null; @endphp
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-head">
                    <div>
                        <span class="eyebrow">{{ $isEdit ? 'EDITAR REGISTRO' : 'NUEVO REGISTRO' }}</span>
                        <h2>{{ $isEdit ? 'Editar usuario' : 'Crear usuario' }}</h2>
                    </div>
                    <a href="{{ route('users') }}" class="modal-close-link">×</a>
                </div>

                <form method="POST" action="{{ route('users.save') }}" class="form-grid">
                    @csrf
                    <input type="hidden" name="id" value="{{ $editUser['id'] ?? '' }}">

                    <label class="field">
                        <span class="label-row">Nombre completo<em>*</em></span>
                        <input name="name" required value="{{ $editUser['name'] ?? '' }}" placeholder="Nombre y apellidos">
                    </label>

                    <label class="field">
                        <span class="label-row">Correo electrónico<em>*</em></span>
                        <input name="email" type="email" required value="{{ $editUser['email'] ?? '' }}" placeholder="Ej. correo@gmail.com">
                    </label>

                    <label class="field full">
                        <span class="label-row">Rol<em>*</em></span>
                        <select name="role" required>
                            <option value="Empleado" {{ ($editUser['role'] ?? 'Empleado') === 'Empleado' ? 'selected' : '' }}>Empleado</option>
                            <option value="Administrador" {{ ($editUser['role'] ?? '') === 'Administrador' ? 'selected' : '' }}>Administrador</option>
                        </select>
                    </label>

                    <label class="field">
                        <span class="label-row">Contraseña{!! $isEdit ? '' : '<em>*</em>' !!}</span>
                        <input name="password" type="password" {{ $isEdit ? '' : 'required' }} placeholder="{{ $isEdit ? 'Dejar vacío para mantener' : 'Escribe la contraseña' }}">
                    </label>

                    <label class="field">
                        <span class="label-row">Confirmar contraseña{!! $isEdit ? '' : '<em>*</em>' !!}</span>
                        <input name="password_confirm" type="password" {{ $isEdit ? '' : 'required' }} placeholder="Repite la contraseña">
                    </label>

                    <div class="full">
                        <div class="form-actions">
                            <a href="{{ route('users') }}" class="btn secondary">Cancelar</a>
                            <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} {{ $isEdit ? 'Guardar cambios' : 'Crear usuario' }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
