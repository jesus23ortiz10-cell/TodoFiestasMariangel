@php
    use App\Support\Icons;

    $menuItems = [
        ['id' => 'dashboard', 'route' => 'dashboard', 'label' => 'Inicio', 'icon' => 'home'],
        ['id' => 'inventory', 'route' => 'inventory', 'label' => 'Inventario', 'icon' => 'box'],
        ['id' => 'sales', 'route' => 'sales', 'label' => 'Ventas', 'icon' => 'cart'],
        ['id' => 'customers', 'route' => 'customers', 'label' => 'Clientes', 'icon' => 'users'],
        ['id' => 'suppliers', 'route' => 'suppliers', 'label' => 'Proveedores', 'icon' => 'truck'],
        ['id' => 'expenses', 'route' => 'expenses', 'label' => 'Gastos', 'icon' => 'wallet'],
        ['id' => 'reports', 'route' => 'reports', 'label' => 'Reportes', 'icon' => 'chart'],
        ['id' => 'users', 'route' => 'users', 'label' => 'Usuarios', 'icon' => 'user'],
    ];

    $closeModalUrl = url()->current();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['business_name'] ?? 'Todo Fiestas Mariangel' }} — {{ $headTitle }}</title>
    <link rel="stylesheet" href="{{ asset('estilos.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="logo-wrap compact">
            <img src="{{ asset('todo-fiestas-mariangel-logo.png') }}" alt="Todo Fiestas Mariangel">
        </div>

        <nav>
            <span class="nav-caption">MENÚ PRINCIPAL</span>
            @foreach ($menuItems as $item)
                <a href="{{ route($item['route']) }}" class="{{ $page === $item['id'] ? 'active' : '' }}">
                    {!! Icons::svg($item['icon']) !!}
                    <span>{{ $item['label'] }}</span>
                    @if ($page === $item['id'])
                        <i></i>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="sidebar-bottom">
            <div class="support-card">
                <span>¿Necesitas ayuda?</span>
                <p>Consulta la guía rápida del sistema.</p>
                <a class="support-link" href="{{ request()->fullUrlWithQuery(['modal' => 'guia']) }}">Ver guía</a>
            </div>
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" class="logout">
                    {!! Icons::svg('logout') !!} Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <h1>{{ $headTitle }}</h1>
                <p>{{ $headSubtitle }}</p>
            </div>

            <div class="top-actions">
                <div class="date-pill" title="{{ $dateTooltip }}">
                    {!! Icons::svg('calendar', 17) !!} {{ $datePill }}
                </div>

                <a href="{{ request()->fullUrlWithQuery(['modal' => 'notificaciones']) }}" class="icon-btn" aria-label="Notificaciones">
                    {!! Icons::svg('bell') !!}
                    @if (count($lowStockProducts) > 0)
                        <span></span>
                    @endif
                </a>

                <details class="profile-details">
                    <summary class="profile-btn">
                        <div class="avatar">{{ Icons::initials($currentUser['name']) }}</div>
                        <div class="profile-info">
                            <strong>{{ $currentUser['name'] }}</strong>
                            <span>{{ $currentUser['role'] }}</span>
                        </div>
                        <span class="profile-chevron">⌄</span>
                    </summary>

                    <div class="profile-dropdown">
                        <div class="profile-dropdown-head">
                            <div class="avatar">{{ Icons::initials($currentUser['name']) }}</div>
                            <div>
                                <strong>{{ $currentUser['name'] }}</strong>
                                <small>{{ $currentUser['email'] ?? $currentUser['username'] }}</small>
                                <span class="role-tag" style="margin-top:5px;align-self:flex-start">{{ $currentUser['role'] }}</span>
                            </div>
                        </div>

                        <div class="profile-menu-list">
                            <a href="{{ request()->fullUrlWithQuery(['modal' => 'configuracion']) }}" class="profile-menu-item">
                                {!! Icons::svg('settings', 18) !!}
                                <span>Ver configuración</span>
                            </a>

                            <a href="{{ request()->fullUrlWithQuery(['modal' => 'cambiar-cuenta']) }}" class="profile-menu-item">
                                {!! Icons::svg('switch', 18) !!}
                                <span>Cambiar de cuenta</span>
                            </a>

                            <form method="POST" action="{{ route('auth.logout') }}">
                                @csrf
                                <button type="submit" class="profile-menu-item danger">
                                    {!! Icons::svg('logout', 18) !!}
                                    <span>Cerrar sesión</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </details>
            </div>
        </header>

        <div class="content">
            @yield('content')
        </div>
    </main>
</div>

{{-- Modal: Ver configuración --}}
@if ($activeModal === 'configuracion')
    <div class="modal-backdrop">
        <div class="modal">
            <div class="modal-head">
                <div>
                    <span class="eyebrow">PREFERENCIAS Y PERFIL</span>
                    <h2>Configuración de cuenta y negocio</h2>
                </div>
                <a href="{{ $closeModalUrl }}" class="modal-close-link">×</a>
            </div>
            <form method="POST" action="{{ route('account.settings') }}" class="form-grid">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ $closeModalUrl }}">

                <label class="field">
                    <span class="label-row">Nombre visible<em>*</em></span>
                    <input name="name" required value="{{ $currentUser['name'] }}" placeholder="Ej. Milena">
                </label>

                <label class="field">
                    <span class="label-row">Correo electrónico<em>*</em></span>
                    <input name="email" type="email" required value="{{ $currentUser['email'] ?? $currentUser['username'] }}" placeholder="Ej. correo@gmail.com">
                </label>

                <label class="field">
                    <span class="label-row">Rol asignado (base de datos)</span>
                    <input value="{{ $currentUser['role'] }}" disabled style="background:#f6f4f8;color:#7a7284">
                </label>

                <label class="field">
                    <span class="label-row">Nueva contraseña (opcional)</span>
                    <input name="new_password" type="password" placeholder="Dejar vacío para mantener actual">
                </label>

                <label class="field">
                    <span class="label-row">Nombre del negocio<em>*</em></span>
                    <input name="business_name" required value="{{ $settings['business_name'] ?? 'Todo Fiestas Mariangel' }}">
                </label>

                <label class="field">
                    <span class="label-row">Ubicación / Sede<em>*</em></span>
                    <input name="location" required value="{{ $settings['location'] ?? 'Salazar, Norte de Santander' }}">
                </label>

                <label class="field full">
                    <span class="label-row">Alerta global de stock mínimo (unidades)</span>
                    <input name="default_min_stock" type="number" min="1" value="{{ $settings['default_min_stock'] ?? 10 }}">
                </label>

                <div class="full">
                    <div class="form-actions">
                        <a href="{{ $closeModalUrl }}" class="btn secondary">Cancelar</a>
                        <button type="submit" class="btn primary">{!! Icons::svg('check', 18) !!} Guardar configuración</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Modal: Cambiar de cuenta --}}
@if ($activeModal === 'cambiar-cuenta')
    <div class="modal-backdrop">
        <div class="modal">
            <div class="modal-head">
                <div>
                    <span class="eyebrow">SESIÓN Y ACCESO</span>
                    <h2>Cambiar de cuenta</h2>
                </div>
                <a href="{{ $closeModalUrl }}" class="modal-close-link">×</a>
            </div>
            <div class="account-list">
                @foreach ($activeUsers as $idx => $u)
                    @php
                        $uEmail = $u['email'] ?? $u['username'];
                        $curEmail = $currentUser['email'] ?? $currentUser['username'];
                        $isCurrent = (int) $u['id'] === (int) ($currentUser['id'] ?? 0) || mb_strtolower($uEmail) === mb_strtolower($curEmail);
                    @endphp
                    <form method="POST" action="{{ route('account.switch') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $u['id'] }}">
                        <button type="submit" class="account-card {{ $isCurrent ? 'current' : '' }}">
                            <div class="user-avatar ua{{ $idx % 3 }}">{{ Icons::initials($u['name']) }}</div>
                            <div class="account-card-meta">
                                <strong>{{ $u['name'] }}</strong>
                                <span>{{ $uEmail }} · {{ $u['role'] }}</span>
                            </div>
                            @if ($isCurrent)
                                <span class="status paid">● Cuenta actual</span>
                            @else
                                <span class="text-btn">Cambiar {!! Icons::svg('arrow', 15) !!}</span>
                            @endif
                        </button>
                    </form>
                @endforeach

                <div class="form-actions" style="margin-top:8px">
                    <a href="{{ $closeModalUrl }}" class="btn secondary">Cancelar</a>
                    <form method="POST" action="{{ route('auth.logout') }}">
                        @csrf
                        <input type="hidden" name="cambiar" value="1">
                        <button type="submit" class="btn primary">
                            {!! Icons::svg('user', 18) !!} Iniciar con otra cuenta
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Modal: Notificaciones de stock bajo --}}
@if ($activeModal === 'notificaciones')
    <div class="modal-backdrop">
        <div class="modal">
            <div class="modal-head">
                <div>
                    <span class="eyebrow">ALERTAS DEL SISTEMA</span>
                    <h2>Productos con stock bajo ({{ count($lowStockProducts) }})</h2>
                </div>
                <a href="{{ $closeModalUrl }}" class="modal-close-link">×</a>
            </div>
            <div class="detail-list">
                @forelse (array_slice($lowStockProducts, 0, 8) as $p)
                    <div class="detail-item">
                        <span>{{ $p['name'] }} ({{ $p['code'] }})</span>
                        <strong style="color:#d53b61">{{ $p['stock'] }} uds · Mín. {{ $p['min_stock'] ?? 10 }}</strong>
                    </div>
                @empty
                    <div class="empty-row">Todo el inventario está al día</div>
                @endforelse
                <div class="form-actions">
                    <a href="{{ $closeModalUrl }}" class="btn secondary">Cerrar</a>
                    <a href="{{ route('inventory', ['stock' => 'Stock bajo']) }}" class="btn primary">Ir a inventario</a>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Modal: Guía rápida --}}
@if ($activeModal === 'guia')
    <div class="modal-backdrop">
        <div class="modal">
            <div class="modal-head">
                <div>
                    <span class="eyebrow">CENTRO DE AYUDA</span>
                    <h2>Guía rápida — {{ $settings['business_name'] ?? 'Todo Fiestas Mariangel' }}</h2>
                </div>
                <a href="{{ $closeModalUrl }}" class="modal-close-link">×</a>
            </div>
            <div class="detail-list">
                <div class="detail-item"><span>1. Inicio y Acceso</span><strong>Tu rol se asigna automáticamente según tu cuenta en la base de datos.</strong></div>
                <div class="detail-item"><span>2. Inventario</span><strong>Registra productos con lector o código EAN-13 y controla alertas de stock bajo.</strong></div>
                <div class="detail-item"><span>3. Punto de venta</span><strong>Escanea el código o busca por nombre, elige Efectivo/Nequi/Daviplata y guarda la venta.</strong></div>
                <div class="detail-item"><span>4. Reportes</span><strong>Consulta gráficas de desempeño y descarga reportes en CSV para Excel.</strong></div>
                <div class="form-actions">
                    <a href="{{ $closeModalUrl }}" class="btn primary">Entendido</a>
                </div>
            </div>
        </div>
    </div>
@endif

@if (session('notice'))
    <div class="action-toast">
        <span>{!! Icons::svg('check', 17) !!}</span>
        {{ session('notice') }}
    </div>
@endif
</body>
</html>
