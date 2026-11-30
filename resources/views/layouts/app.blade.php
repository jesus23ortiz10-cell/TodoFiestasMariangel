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
            <img src="{{ asset('Logo festivo Mariangel Todo Fiestas.png') }}" alt="Todo Fiestas Mariangel">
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

{{-- Visor de imágenes (Lightbox) con cierre por Esc o clic afuera --}}
<div id="global-image-lightbox" class="modal-backdrop" style="display:none;z-index:9999;background:rgba(20,14,28,.82);padding:24px" aria-hidden="true">
    <div style="position:relative;max-width:92vw;max-height:90vh;display:flex;flex-direction:column;align-items:center">
        <button type="button" id="global-lightbox-close" aria-label="Cerrar imagen (Esc)" style="position:absolute;top:-14px;right:-14px;width:36px;height:36px;border-radius:50%;border:0;background:#fff;color:#2e2538;font-size:22px;font-weight:800;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.28);display:grid;place-items:center;line-height:1">×</button>
        <img id="global-lightbox-img" src="" alt="Vista previa de imagen" style="max-width:88vw;max-height:82vh;object-fit:contain;border-radius:14px;background:#fff;padding:6px;box-shadow:0 16px 40px rgba(0,0,0,.45)">
        <span style="margin-top:10px;color:#fff;font-size:12px;font-weight:700;background:rgba(0,0,0,.45);padding:5px 12px;border-radius:999px">Presiona Esc para salir de la imagen</span>
    </div>
</div>

<script>
(function () {
    var lightbox = document.getElementById('global-image-lightbox');
    var lightboxImg = document.getElementById('global-lightbox-img');
    var lightboxClose = document.getElementById('global-lightbox-close');

    function closeLightbox() {
        if (lightbox && lightbox.style.display !== 'none') {
            lightbox.style.display = 'none';
            if (lightboxImg) lightboxImg.src = '';
            return true;
        }
        return false;
    }

    window.openImageLightbox = function (url) {
        if (!lightbox || !lightboxImg || !url) return;
        lightboxImg.src = url;
        lightbox.style.display = 'grid';
    };

    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }

    if (lightbox) {
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    // Interceptar clics en enlaces de imágenes o comprobantes para abrirlos dentro del visor con soporte Esc
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-lightbox], a[href$=".png"], a[href$=".jpg"], a[href$=".jpeg"], a[href$=".webp"], a[href$=".bmp"]');
        if (link && link.getAttribute('href')) {
            e.preventDefault();
            window.openImageLightbox(link.getAttribute('href'));
            return;
        }

        // Cerrar cualquier modal al hacer clic en el fondo oscuro (backdrop)
        if (e.target.classList && e.target.classList.contains('modal-backdrop') && e.target.id !== 'global-image-lightbox') {
            var closeLink = e.target.querySelector('.modal-close-link');
            if (closeLink && closeLink.href) {
                window.location.href = closeLink.href;
            }
        }
    });

    // Cierre universal con la tecla Escape (Esc) en todos los módulos
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' && e.key !== 'Esc' && e.keyCode !== 27) {
            return;
        }

        // 1. Si está viendo una imagen en pantalla completa, cerrarla primero
        if (closeLightbox()) {
            e.preventDefault();
            return;
        }

        // 2. Si hay un modal abierto en cualquier módulo (Agregar producto, Categoría, Cliente, Proveedor, Gasto, Reporte, Abono, Usuario, Configuración, etc.)
        var closeLinks = document.querySelectorAll('.modal-backdrop .modal-close-link');
        for (var i = closeLinks.length - 1; i >= 0; i--) {
            var link = closeLinks[i];
            if (link && link.href && link.offsetParent !== null) {
                e.preventDefault();
                window.location.href = link.href;
                return;
            }
        }

        // 3. Si el menú desplegable del perfil está abierto, cerrarlo
        var openDetails = document.querySelector('details.profile-details[open]');
        if (openDetails) {
            e.preventDefault();
            openDetails.removeAttribute('open');
            return;
        }

        // 4. Si el cursor está dentro de un campo de texto o buscador, quitar el foco
        if (document.activeElement && typeof document.activeElement.blur === 'function' && document.activeElement !== document.body) {
            document.activeElement.blur();
        }
    });
})();
</script>
</body>
</html>
