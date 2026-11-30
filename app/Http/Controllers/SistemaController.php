<?php

namespace App\Http\Controllers;

use App\Services\ReceiptOcrService;
use App\Services\TodoFiestasStore;
use App\Support\Icons;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SistemaController extends Controller
{
    private function currentUser(Request $request): ?array
    {
        $user = $request->session()->get('tfm_user');
        return is_array($user) ? $user : null;
    }

    private function sharedViewData(Request $request, TodoFiestasStore $store, string $page): array
    {
        $settings = $store->getSettings();
        $products = $store->getProducts();
        $users = $store->getUsers();

        $sessionUser = $this->currentUser($request);
        $dbUser = (!empty($sessionUser['id'])) ? $store->findUserById((int) $sessionUser['id']) : null;
        if ($dbUser) {
            $user = [
                'id' => $dbUser['id'],
                'name' => $dbUser['name'],
                'email' => $dbUser['email'],
                'username' => $dbUser['email'],
                'role' => $dbUser['role'],
            ];
            $request->session()->put('tfm_user', $user);
        } else {
            $user = $sessionUser ?? ($users[0] ?? [
                'id' => 1,
                'name' => 'Usuario',
                'email' => '',
                'username' => '',
                'role' => 'Empleado',
            ]);
        }

        $now = Carbon::now('America/Bogota');
        $minDefault = (int) ($settings['default_min_stock'] ?? 10);

        // Productos cuyo stock es menor al stock mínimo configurado en la tabla productos (o al global si es 0)
        $lowStockProducts = array_values(array_filter(
            $products,
            function (array $p) use ($minDefault) {
                $threshold = (int) ($p['min_stock'] ?? 0);
                if ($threshold <= 0) {
                    $threshold = $minDefault;
                }
                return (int) $p['stock'] < $threshold;
            }
        ));

        $firstName = explode(' ', trim((string) ($user['name'] ?? 'Usuario')))[0] ?: 'Usuario';
        $isAdmin = ($user['role'] ?? 'Administrador') === 'Administrador';

        $titles = [
            'dashboard' => [
                'title' => Icons::greeting($now) . ', ' . $firstName . '!',
                'subtitle' => $isAdmin
                    ? 'Aquí tienes el resumen de ' . ($settings['business_name'] ?? 'tu negocio') . ' hoy.'
                    : 'Panel operativo de ' . ($user['role'] ?? 'Empleado') . ' · ' . ($settings['business_name'] ?? 'Todo Fiestas Mariangel'),
            ],
            'inventory' => [
                'title' => 'Inventario',
                'subtitle' => 'Consulta y administra todos los productos.',
            ],
            'sales' => [
                'title' => 'Punto de venta',
                'subtitle' => 'Registra ventas de forma rápida y sencilla.',
            ],
            'customers' => [
                'title' => 'Clientes',
                'subtitle' => 'Administra la información de tus clientes.',
            ],
            'suppliers' => [
                'title' => 'Proveedores',
                'subtitle' => 'Controla tus proveedores, facturas y pagos.',
            ],
            'expenses' => [
                'title' => 'Gastos operativos',
                'subtitle' => 'Registra y consulta los gastos del negocio.',
            ],
            'reports' => [
                'title' => 'Reportes',
                'subtitle' => 'Analiza el rendimiento de tu negocio.',
            ],
            'users' => [
                'title' => 'Usuarios',
                'subtitle' => 'Administra los accesos y roles del sistema.',
            ],
        ];

        return [
            'page' => $page,
            'headTitle' => $titles[$page]['title'] ?? $titles['dashboard']['title'],
            'headSubtitle' => $titles[$page]['subtitle'] ?? $titles['dashboard']['subtitle'],
            'currentUser' => $user,
            'isAdmin' => $isAdmin,
            'settings' => $settings,
            'now' => $now,
            'datePill' => Icons::formatDatePill($now),
            'dateTooltip' => Icons::formatDateTooltip($now),
            'lowStockProducts' => $lowStockProducts,
            'activeUsers' => $users,
            'activeModal' => (string) $request->query('modal', ''),
            'allProducts' => $products,
        ];
    }

    public function showLogin(Request $request, TodoFiestasStore $store)
    {
        if ($this->currentUser($request) && !$request->boolean('cambiar')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'settings' => $store->getSettings(),
            'showPassword' => $request->boolean('ver'),
            'typedEmail' => '',
            'typedPass' => '',
        ]);
    }

    public function login(Request $request, TodoFiestasStore $store)
    {
        $emailInput = trim((string) $request->input('email', $request->input('username', '')));
        $password = (string) $request->input('password', '');

        if ($request->has('toggle_password')) {
            return view('auth.login', [
                'settings' => $store->getSettings(),
                'showPassword' => $request->input('toggle_password') === '1',
                'typedEmail' => $emailInput,
                'typedPass' => $password,
            ]);
        }

        if ($emailInput === '' || $password === '') {
            return redirect()->route('auth.login.form')
                ->with('login_error', 'Ingresa tu correo y contraseña.');
        }

        $matched = $store->findUserForLogin($emailInput);
        if (!$matched) {
            return redirect()->route('auth.login.form')
                ->with('login_error', 'El correo ingresado no está registrado en la base de datos.');
        }

        $storedPass = (string) ($matched['password'] ?? '');
        $validPass = $this->verifyStoredPassword($password, $storedPass);

        if (!$validPass) {
            return redirect()->route('auth.login.form')
                ->with('login_error', 'Contraseña incorrecta.');
        }

        $sessionUser = [
            'id' => $matched['id'],
            'name' => $matched['name'],
            'email' => $matched['email'],
            'username' => $matched['email'],
            'role' => $matched['role'],
        ];

        $request->session()->put('tfm_user', $sessionUser);
        if (!$request->session()->has('tfm_cart')) {
            $request->session()->put('tfm_cart', []);
        }

        return redirect()->route('dashboard')
            ->with('notice', 'Sesión iniciada como ' . $sessionUser['name'] . ' (' . $sessionUser['role'] . ')');
    }

    public function logout(Request $request): RedirectResponse
    {
        $another = $request->boolean('cambiar');
        $request->session()->forget('tfm_user');

        if ($another) {
            return redirect()->route('auth.login.form', ['cambiar' => 1])
                ->with('notice', 'Ingresa los datos de la otra cuenta');
        }

        return redirect()->route('auth.login.form')
            ->with('notice', 'Sesión cerrada correctamente');
    }

    public function switchAccount(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $userId = (int) $request->input('user_id', 0);
        $u = $store->findUserById($userId);

        if ($u) {
            $sessionUser = [
                'id' => $u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'username' => $u['email'],
                'role' => $u['role'],
            ];
            $request->session()->put('tfm_user', $sessionUser);

            return redirect()->route('dashboard')
                ->with('notice', 'Cambiaste a la cuenta de ' . $u['name'] . ' (' . $u['role'] . ')');
        }

        return redirect()->route('auth.login.form', ['cambiar' => 1]);
    }

    public function saveSettings(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('auth.login.form');
        }

        $dbUser = !empty($user['id']) ? $store->findUserById((int) $user['id']) : null;
        $roleFromDb = $dbUser['role'] ?? ($user['role'] ?? 'Empleado');

        $name = trim((string) $request->input('name', $user['name'])) ?: $user['name'];
        $email = trim((string) $request->input('email', $user['email'] ?? $user['username'] ?? '')) ?: ($user['email'] ?? '');
        $newPassword = trim((string) $request->input('new_password', ''));

        $store->saveSettings([
            'business_name' => trim((string) $request->input('business_name', 'Todo Fiestas Mariangel')) ?: 'Todo Fiestas Mariangel',
            'location' => trim((string) $request->input('location', 'Salazar, Norte de Santander')) ?: 'Salazar, Norte de Santander',
            'default_min_stock' => max(1, (int) $request->input('default_min_stock', 10)),
        ]);

        if (!empty($user['id'])) {
            try {
                $store->saveUser([
                    'id' => (int) $user['id'],
                    'name' => $name,
                    'email' => $email,
                    'role' => $roleFromDb,
                    'password' => $newPassword,
                ]);
            } catch (QueryException) {
                return redirect()->to($this->cleanBackUrl($request))
                    ->with('notice', 'Ese correo ya está en uso por otro usuario');
            }
        }

        $user['name'] = $name;
        $user['email'] = $email;
        $user['username'] = $email;
        $user['role'] = $roleFromDb;
        $request->session()->put('tfm_user', $user);

        return redirect()->to($this->cleanBackUrl($request))
            ->with('notice', 'Configuración guardada en la base de datos');
    }

    public function dashboard(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'dashboard');
        $now = $shared['now'];

        $sales = $store->getSales();
        $expenses = $store->getExpenses();
        $customers = $store->getCustomers();

        $todayIso = $now->toDateString();
        $todaySales = array_values(array_filter(
            $sales,
            fn (array $s) => ($s['iso_date'] ?? '') === $todayIso
        ));
        $todayTotal = array_sum(array_map(fn ($s) => (float) ($s['total'] ?? 0), $todaySales));

        $monthExpenses = array_values(array_filter(
            $expenses,
            fn (array $e) => (int) ($e['month'] ?? 0) === (int) $now->month && (int) ($e['year'] ?? 0) === (int) $now->year
        ));
        $monthExpensesTotal = array_sum(array_map(fn ($e) => (float) ($e['total'] ?? 0), $monthExpenses));

        $period = $request->query('periodo', 'semana') === 'mes' ? 'mes' : 'semana';
        $isWeek = $period === 'semana';
        $todayWeekIdx = (int) $now->dayOfWeekIso - 1;
        $shortMonth = Icons::shortMonthName((int) $now->month);
        $fullMonth = Icons::monthName((int) $now->month);

        if ($isWeek) {
            $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY);
            $barLabels = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
            $dailyTotals = array_fill(0, 7, 0.0);

            foreach ($sales as $s) {
                $sDate = Carbon::parse($s['iso_date'], 'America/Bogota');
                $diff = $startOfWeek->diffInDays($sDate, false);
                if ($diff >= 0 && $diff < 7) {
                    $dailyTotals[$diff] += (float) $s['total'];
                }
            }

            $maxVal = max(1.0, max($dailyTotals));
            $bars = array_map(
                fn ($v) => $v > 0 ? max(12, (int) round(($v / $maxVal) * 90)) : 4,
                $dailyTotals
            );
            $highlightIdx = $todayWeekIdx;
            $highlightLabel = '$' . number_format($todayTotal / 1000, 1, ',', '.') . 'K';
        } else {
            $maxDay = max(7, (int) $now->day);
            $days = [
                1,
                max(2, (int) round($maxDay * 0.18)),
                max(3, (int) round($maxDay * 0.35)),
                max(4, (int) round($maxDay * 0.52)),
                max(5, (int) round($maxDay * 0.68)),
                max(6, (int) round($maxDay * 0.84)),
                $maxDay,
            ];
            $bucketTotals = array_fill(0, 7, 0.0);
            $monthTotal = 0.0;
            foreach ($sales as $s) {
                if ((int) $s['month'] === (int) $now->month && (int) $s['year'] === (int) $now->year) {
                    $monthTotal += (float) $s['total'];
                    $bucketIdx = min(6, (int) floor(((int) $s['day'] - 1) / max(1, $maxDay / 7)));
                    $bucketTotals[$bucketIdx] += (float) $s['total'];
                }
            }
            $maxVal = max(1.0, max($bucketTotals));
            $bars = array_map(
                fn ($v) => $v > 0 ? max(12, (int) round(($v / $maxVal) * 90)) : 4,
                $bucketTotals
            );
            $barLabels = array_map(fn ($d) => $d . ' ' . $shortMonth, $days);
            $highlightIdx = 6;
            $highlightLabel = '$' . number_format($monthTotal / 1000, 1, ',', '.') . 'K';
        }

        return view('modules.dashboard', array_merge($shared, [
            'todaySales' => $todaySales,
            'todayTotal' => $todayTotal,
            'monthExpensesTotal' => $monthExpensesTotal,
            'monthExpensesCount' => count($monthExpenses),
            'customersCount' => count($customers),
            'period' => $period,
            'isWeek' => $isWeek,
            'bars' => $bars,
            'barLabels' => $barLabels,
            'highlightIdx' => $highlightIdx,
            'highlightLabel' => $highlightLabel,
            'fullMonth' => $fullMonth,
            'recentSales' => array_slice($sales, 0, 5),
        ]));
    }

    public function inventory(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'inventory');
        $allProducts = $shared['allProducts'];
        $minDefault = (int) ($shared['settings']['default_min_stock'] ?? 10);

        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('categoria', 'Todas las categorías');
        $stockFilter = (string) $request->query('stock', 'Todo el stock');
        $pageNum = max(1, (int) $request->query('pagina', 1));
        $pageSize = 6;

        $categories = $store->getCategoryNames();

        $filtered = array_values(array_filter($allProducts, function (array $p) use ($search, $category, $stockFilter, $minDefault) {
            $q = mb_strtolower($search);
            $matchSearch = $q === ''
                || str_contains(mb_strtolower($p['name']), $q)
                || str_contains(mb_strtolower($p['code']), $q);
            $matchCat = $category === 'Todas las categorías' || $p['category'] === $category;
            $threshold = (int) ($p['min_stock'] ?? 0) > 0 ? (int) $p['min_stock'] : $minDefault;
            $isLow = (int) $p['stock'] < $threshold;
            $matchStock = $stockFilter === 'Todo el stock' || ($stockFilter === 'Stock bajo' && $isLow);
            return $matchSearch && $matchCat && $matchStock;
        }));

        $totalPages = max(1, (int) ceil(count($filtered) / $pageSize));
        if ($pageNum > $totalPages) {
            $pageNum = $totalPages;
        }
        $paged = array_slice($filtered, ($pageNum - 1) * $pageSize, $pageSize);

        $editProduct = null;
        if ($request->filled('editar')) {
            $editId = (int) $request->query('editar');
            foreach ($allProducts as $p) {
                if ((int) $p['id'] === $editId) {
                    $editProduct = $p;
                    break;
                }
            }
        }

        $scanMode = $request->boolean('escanear');
        $scannedCode = trim((string) $request->query('codigo', ''));

        return view('modules.inventory', array_merge($shared, [
            'categories' => $categories,
            'search' => $search,
            'category' => $category,
            'stockFilter' => $stockFilter,
            'pageNum' => $pageNum,
            'pageSize' => $pageSize,
            'totalPages' => $totalPages,
            'filteredCount' => count($filtered),
            'products' => $paged,
            'editProduct' => $editProduct,
            'openProductModal' => $request->query('modal') === 'producto' || $editProduct !== null || $scanMode || $scannedCode !== '',
            'openCategoryModal' => $request->query('modal') === 'categoria',
            'scanMode' => $scanMode,
            'scannedCode' => $scannedCode,
        ]));
    }

    public function saveCategory(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $name = trim((string) $request->input('name', ''));
        $description = trim((string) $request->input('description', ''));

        if ($name === '') {
            return redirect()->route('inventory', ['modal' => 'categoria'])
                ->with('notice', 'Escribe el nombre de la categoría');
        }

        $result = $store->saveCategory($name, $description);
        $msg = $result['created']
            ? 'Categoría "' . $result['name'] . '" añadida correctamente'
            : 'La categoría "' . $result['name'] . '" ya estaba registrada';

        return redirect()->route('inventory', ['categoria' => $result['name']])
            ->with('notice', $msg);
    }

    public function saveProduct(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $user = $this->currentUser($request);
        $id = (int) $request->input('id', 0);
        $code = trim((string) $request->input('code', ''));

        if ($request->boolean('scan_lookup')) {
            if ($code === '') {
                return redirect()->route('inventory', array_filter([
                    'modal' => 'producto',
                    'editar' => $id ?: null,
                    'escanear' => 1,
                ]))->with('notice', 'Pasa el producto por el lector de código de barras');
            }

            if ($id === 0) {
                $existing = $store->findProductByCode($code);
                if ($existing) {
                    return redirect()->route('inventory', ['editar' => $existing['id']])
                        ->with('notice', 'Código leído: este producto ya existe en el inventario');
                }
            }

            return redirect()->route('inventory', array_filter([
                'modal' => 'producto',
                'editar' => $id ?: null,
                'codigo' => $code,
            ]))->with('notice', 'Código de barras leído: ' . $code);
        }

        try {
            $store->saveProduct([
                'id' => $id,
                'code' => $code,
                'name' => trim((string) $request->input('name', '')),
                'category' => trim((string) $request->input('category', 'Globos')),
                'price' => $this->parseMoney($request->input('price')),
                'stock' => max(0, (int) $request->input('stock', 0)),
                'min_stock' => max(0, (int) $request->input('min_stock', 5)),
            ], (int) ($user['id'] ?? 0));
        } catch (QueryException) {
            return redirect()->route('inventory', ['modal' => 'producto', 'codigo' => $code])
                ->with('notice', 'Ese código de barras ya está registrado en otro producto');
        }

        return redirect()->route('inventory')
            ->with('notice', $id ? 'Producto actualizado en la base de datos' : 'Producto guardado en inventario');
    }

    public function deleteProduct(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        try {
            $store->deleteProduct($id);
        } catch (QueryException) {
            return redirect()->route('inventory')
                ->with('notice', 'No se puede eliminar este producto porque ya tiene ventas asociadas');
        }

        return redirect()->route('inventory')
            ->with('notice', 'Producto eliminado del inventario');
    }

    public function sales(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'sales');
        $tab = $request->query('tab', 'pos') === 'history' ? 'history' : 'pos';
        $cart = (array) $request->session()->get('tfm_cart', []);
        $posOptions = (array) $request->session()->get('tfm_pos', [
            'customer_id' => 0,
            'method' => 'Efectivo',
            'discount' => 0,
            'received' => 0,
        ]);

        $subtotal = 0.0;
        foreach ($cart as $c) {
            $subtotal += (float) $c['price'] * (int) $c['qty'];
        }
        $discount = (int) ($posOptions['discount'] ?? 0);
        $finalTotal = max(0.0, $subtotal - $discount);
        $received = (float) ($posOptions['received'] ?? 0);

        $activeMethod = ($posOptions['method'] ?? 'Efectivo') === 'Efectivo' ? 'Efectivo' : 'Transferencia';
        $selectedTransfer = (string) ($posOptions['transfer_option'] ?? 'Nequi');
        $isCrediContado = $activeMethod === 'Transferencia' && $selectedTransfer === 'Credi-contado';

        $creditDebt = 0.0;
        if ($isCrediContado) {
            $storedDebt = (float) ($posOptions['credit_debt'] ?? 0);
            if ($received > 0) {
                $creditDebt = max(0.0, $finalTotal - $received);
            } elseif ($storedDebt > 0 && $finalTotal > 0) {
                $creditDebt = min($finalTotal, $storedDebt);
                $received = max(0.0, $finalTotal - $creditDebt);
            } else {
                $creditDebt = $finalTotal;
            }
            $changeAmount = ($received > $finalTotal && $finalTotal > 0) ? ($received - $finalTotal) : 0.0;
            $missingAmount = 0.0;
        } else {
            $changeAmount = ($received > $finalTotal && $finalTotal > 0) ? ($received - $finalTotal) : 0.0;
            $missingAmount = ($received > 0 && $received < $finalTotal) ? ($finalTotal - $received) : 0.0;
        }

        $allSales = $store->getSales();
        $historySearch = trim((string) $request->query('q', ''));
        $dateFrom = trim((string) $request->query('desde', ''));
        $dateTo = trim((string) $request->query('hasta', ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $filteredSales = array_values(array_filter($allSales, function (array $s) use ($historySearch, $dateFrom, $dateTo) {
            $q = mb_strtolower($historySearch);
            $matchName = $q === '' || str_contains(mb_strtolower($s['customer']), $q);
            $saleDate = (string) ($s['iso_date'] ?? '');
            $matchFrom = $dateFrom === '' || ($saleDate !== '' && $saleDate >= $dateFrom);
            $matchTo = $dateTo === '' || ($saleDate !== '' && $saleDate <= $dateTo);
            return $matchName && $matchFrom && $matchTo;
        }));
        $rangeTotal = array_sum(array_map(fn ($s) => (float) ($s['total'] ?? 0), $filteredSales));

        $editAbonoSale = null;
        if ($request->filled('abonar')) {
            $abonarId = (int) $request->query('abonar');
            foreach ($allSales as $saleItem) {
                if ((int) ($saleItem['raw_id'] ?? 0) === $abonarId) {
                    $editAbonoSale = $saleItem;
                    break;
                }
            }
        }

        return view('modules.sales', array_merge($shared, [
            'tab' => $tab,
            'products' => $shared['allProducts'],
            'customers' => $store->getCustomers(),
            'cart' => $cart,
            'posOptions' => $posOptions,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'finalTotal' => $finalTotal,
            'received' => $received,
            'creditDebt' => $creditDebt,
            'isCrediContado' => $isCrediContado,
            'changeAmount' => $changeAmount,
            'missingAmount' => $missingAmount,
            'historySearch' => $historySearch,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filteredSales' => $filteredSales,
            'rangeTotal' => $rangeTotal,
            'editAbonoSale' => $editAbonoSale,
        ]));
    }

    public function cartAdd(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $query = mb_strtolower(trim((string) $request->input('code', '')));
        if ($query === '') {
            return redirect()->route('sales');
        }

        $found = null;
        foreach ($store->getProducts() as $p) {
            if (($p['code'] !== '' && mb_strtolower($p['code']) === $query) || str_contains(mb_strtolower($p['name']), $query)) {
                $found = $p;
                break;
            }
        }

        if (!$found) {
            return redirect()->route('sales')->with('notice', 'Producto no encontrado en inventario');
        }

        $cart = (array) $request->session()->get('tfm_cart', []);
        $key = $found['code'] !== '' ? $found['code'] : ('ID-' . $found['id']);
        $updated = false;
        foreach ($cart as &$item) {
            if (($item['code'] ?? '') === $key || (int) ($item['id'] ?? 0) === (int) $found['id']) {
                $item['qty'] = (int) $item['qty'] + 1;
                $updated = true;
                break;
            }
        }
        unset($item);

        if (!$updated) {
            $cart[] = [
                'id' => (int) $found['id'],
                'name' => $found['name'],
                'code' => $key,
                'price' => (float) $found['price'],
                'qty' => 1,
            ];
        }

        $request->session()->put('tfm_cart', $cart);
        return redirect()->route('sales');
    }

    public function cartQty(Request $request): RedirectResponse
    {
        $code = (string) $request->input('code', '');
        $delta = (int) $request->input('delta', 0);
        $cart = (array) $request->session()->get('tfm_cart', []);

        foreach ($cart as &$item) {
            if (($item['code'] ?? '') === $code) {
                $item['qty'] = max(1, (int) $item['qty'] + $delta);
                break;
            }
        }
        unset($item);

        $request->session()->put('tfm_cart', $cart);
        return redirect()->route('sales');
    }

    public function cartRemove(Request $request): RedirectResponse
    {
        $code = (string) $request->input('code', '');
        $cart = array_values(array_filter(
            (array) $request->session()->get('tfm_cart', []),
            fn ($i) => ($i['code'] ?? '') !== $code
        ));
        $request->session()->put('tfm_cart', $cart);
        return redirect()->route('sales');
    }

    public function cartClear(Request $request): RedirectResponse
    {
        $request->session()->put('tfm_cart', []);
        $pos = (array) $request->session()->get('tfm_pos', []);
        $pos['receipts'] = [];
        $pos['received'] = 0;
        $request->session()->put('tfm_pos', $pos);
        return redirect()->route('sales');
    }

    public function cartOptions(Request $request): RedirectResponse
    {
        $pos = (array) $request->session()->get('tfm_pos', [
            'customer_id' => 0,
            'method' => 'Efectivo',
            'discount' => 0,
            'received' => 0,
        ]);

        if ($request->has('toggle_discount')) {
            $pos['discount'] = !empty($pos['discount']) ? 0 : 10000;
        }
        if ($request->filled('method')) {
            $pos['method'] = (string) $request->input('method');
        }
        if ($request->filled('transfer_option')) {
            $pos['method'] = 'Transferencia';
            $pos['transfer_option'] = (string) $request->input('transfer_option');
        }
        if ($request->has('customer_id')) {
            $pos['customer_id'] = (int) $request->input('customer_id', 0);
        }
        if ($request->has('received')) {
            $pos['received'] = $this->parseMoney($request->input('received'));
        }

        $request->session()->put('tfm_pos', $pos);
        return redirect()->route('sales');
    }

    public function registerSale(Request $request, TodoFiestasStore $store, ReceiptOcrService $ocr): RedirectResponse
    {
        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('auth.login.form');
        }

        $pos = (array) $request->session()->get('tfm_pos', []);
        $customerId = (int) $request->input('customer_id', $pos['customer_id'] ?? 0);
        $method = trim((string) $request->input('method', $pos['method'] ?? 'Efectivo')) ?: 'Efectivo';
        $transferOption = trim((string) $request->input('transfer_option', $pos['transfer_option'] ?? 'Nequi')) ?: 'Nequi';
        $discount = (int) ($pos['discount'] ?? 0);
        $receipts = is_array($pos['receipts'] ?? null) ? $pos['receipts'] : [];

        // Eliminar un comprobante subido
        if ($request->filled('remove_receipt')) {
            $removeId = (string) $request->input('remove_receipt');
            $receipts = array_values(array_filter($receipts, fn ($r) => ($r['id'] ?? '') !== $removeId));
            $pos['receipts'] = $receipts;
            $pos['customer_id'] = $customerId;
            $pos['method'] = $method;
            $pos['transfer_option'] = $transferOption;
            $pos['received'] = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $receipts));
            $request->session()->put('tfm_pos', $pos);

            return redirect()->route('sales')->with('notice', 'Imagen de transferencia eliminada');
        }

        $rawReceived = trim((string) $request->input('received', ''));
        $received = $rawReceived !== ''
            ? $this->parseMoney($rawReceived)
            : (float) ($pos['received'] ?? 0);

        // Procesar imágenes de comprobantes de transferencia subidas y extraer su monto con OCR
        $uploadedAny = false;
        $lastDetectedAmount = 0.0;
        if ($request->hasFile('receipt_images')) {
            $files = $request->file('receipt_images');
            if (!is_array($files)) {
                $files = [$files];
            }

            $destDir = public_path('comprobantes');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }

            foreach ($files as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $safeExt = in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'bmp'], true) ? $ext : 'png';
                $fileName = 'comp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $safeExt;
                $file->move($destDir, $fileName);
                $fullPath = $destDir . DIRECTORY_SEPARATOR . $fileName;

                $ocrResult = $ocr->extractAmountFromImage($fullPath);
                $detectedAmount = (float) ($ocrResult['amount'] ?? 0.0);
                $lastDetectedAmount = $detectedAmount;
                $uploadedAny = true;

                $receipts[] = [
                    'id' => uniqid('rec_'),
                    'url' => 'comprobantes/' . $fileName,
                    'name' => $file->getClientOriginalName(),
                    'type' => $transferOption,
                    'amount' => $detectedAmount,
                ];
            }

            $receiptsSum = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $receipts));
            if ($receiptsSum > 0) {
                $received = $receiptsSum;
            }
        }

        $pos['customer_id'] = $customerId;
        $pos['method'] = $method;
        $pos['transfer_option'] = $transferOption;
        $pos['receipts'] = $receipts;
        $pos['received'] = $received;
        $request->session()->put('tfm_pos', $pos);

        if ($request->boolean('upload_receipt')) {
            if (!$uploadedAny) {
                return redirect()->route('sales')->with('notice', 'Selecciona una imagen de la transferencia primero');
            }
            if ($lastDetectedAmount > 0) {
                return redirect()->route('sales')
                    ->with('notice', 'Monto leído de la imagen: ' . Icons::money($lastDetectedAmount) . ' (Total recibido: ' . Icons::money($received) . ')');
            }
            return redirect()->route('sales')
                ->with('notice', 'Imagen subida. No se detectó el número del monto en la imagen; escríbelo en Dinero recibido.');
        }

        $cart = (array) $request->session()->get('tfm_cart', []);
        if (empty($cart)) {
            return redirect()->route('sales')->with('notice', 'Agrega productos antes de registrar la venta');
        }

        $subtotal = 0.0;
        foreach ($cart as $cartItem) {
            $subtotal += (float) ($cartItem['price'] ?? 0) * max(1, (int) ($cartItem['qty'] ?? 1));
        }
        $total = max(0.0, $subtotal - $discount);

        $isCrediContado = $method === 'Transferencia' && $transferOption === 'Credi-contado';
        $isPureCredit = $method === 'Transferencia' && $transferOption === 'Crédito';

        $rawCreditDebt = trim((string) $request->input('credit_debt', ''));
        $creditDebt = 0.0;

        if ($isCrediContado) {
            if ($rawReceived !== '') {
                $received = $this->parseMoney($rawReceived);
                $creditDebt = max(0.0, $total - $received);
            } elseif ($rawCreditDebt !== '') {
                $creditDebt = min($total, $this->parseMoney($rawCreditDebt));
                $received = max(0.0, $total - $creditDebt);
            } else {
                $creditDebt = max(0.0, $total - $received);
            }
            $pos['received'] = $received;
            $pos['credit_debt'] = $creditDebt;
            $request->session()->put('tfm_pos', $pos);
        }

        if ($request->boolean('calc_change')) {
            if (!$isCrediContado && !$isPureCredit && $received > 0 && $received < $total) {
                return redirect()->route('sales')
                    ->with('sale_error', 'Dinero insuficiente: faltan ' . Icons::money($total - $received) . ' para cubrir el total de ' . Icons::money($total) . '.');
            }
            return redirect()->route('sales');
        }

        if ($total > 0) {
            if ($isCrediContado) {
                if ($rawReceived === '' && $rawCreditDebt === '' && $received <= 0) {
                    return redirect()->route('sales')
                        ->with('sale_error', 'Ingresa cuánto paga al contado en el Credi-contado.');
                }
            } elseif (!$isPureCredit) {
                if ($rawReceived === '' && $received <= 0 && $method === 'Efectivo') {
                    return redirect()->route('sales')
                        ->with('sale_error', 'Ingresa el dinero recibido del cliente (mínimo ' . Icons::money($total) . ').');
                }

                if (($rawReceived !== '' || $received > 0 || $method === 'Efectivo') && $received < $total) {
                    $missing = $total - $received;
                    return redirect()->route('sales')
                        ->with('sale_error', 'Pago incompleto: recibiste ' . Icons::money($received) . ' y el total es ' . Icons::money($total) . '. Faltan ' . Icons::money($missing) . '.');
                }
            }
        }

        $effectiveReceived = $isCrediContado
            ? $received
            : ($isPureCredit ? 0.0 : (($received > 0) ? $received : $total));
        $changeToReturn = max(0.0, $effectiveReceived - $total);

        if ($isCrediContado) {
            $cashPart = min($total, $effectiveReceived);
            $debtPart = max(0.0, $total - $cashPart);
            $methodToStore = 'Credi-contado (Contado: ' . Icons::money($cashPart) . ' · Debe: ' . Icons::money($debtPart) . ')';
        } elseif ($isPureCredit) {
            $methodToStore = 'Crédito (Debe: ' . Icons::money($total) . ')';
        } elseif ($method === 'Transferencia') {
            $methodToStore = 'Transferencia · ' . $transferOption;
        } else {
            $methodToStore = $method;
        }

        $newSale = $store->registerSale(
            $cart,
            $customerId > 0 ? $customerId : null,
            (int) ($user['id'] ?? 0),
            $total,
            $methodToStore
        );
        $newSale['received'] = $effectiveReceived;
        $newSale['change'] = $changeToReturn;
        $newSale['is_credi_contado'] = $isCrediContado;
        $newSale['cash_paid'] = $isCrediContado ? min($total, $effectiveReceived) : $effectiveReceived;
        $newSale['credit_debt'] = $isCrediContado ? max(0.0, $total - min($total, $effectiveReceived)) : ($isPureCredit ? $total : 0.0);

        $request->session()->put('tfm_cart', []);
        $request->session()->put('tfm_pos', [
            'customer_id' => 0,
            'method' => $method,
            'transfer_option' => $transferOption,
            'receipts' => [],
            'discount' => 0,
            'received' => 0,
            'credit_debt' => 0,
        ]);

        return redirect()->route('sales')->with('done_sale', $newSale);
    }

    public function saveSaleAbono(Request $request, TodoFiestasStore $store, ReceiptOcrService $ocr): RedirectResponse
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $saleId = (int) $request->input('sale_id', 0);
        $mode = (string) $request->input('mode', 'add');
        if (!in_array($mode, ['add', 'subtract', 'set_total', 'pay_all'], true)) {
            $mode = 'add';
        }

        $rawAmount = (string) $request->input('amount', '0');
        $amount = $this->parseMoney($rawAmount);
        $imageUrl = trim((string) $request->input('current_image_url', ''));
        $uploadedNew = false;
        $detectedAmount = 0.0;

        if ($request->hasFile('abono_image')) {
            $file = $request->file('abono_image');
            if ($file && $file->isValid()) {
                $destDir = public_path('comprobantes');
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0775, true);
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $safeExt = in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'bmp'], true) ? $ext : 'png';
                $fileName = 'abono_v_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $safeExt;
                $file->move($destDir, $fileName);
                $fullPath = $destDir . DIRECTORY_SEPARATOR . $fileName;

                $imageUrl = 'comprobantes/' . $fileName;
                $uploadedNew = true;
                $ocrRes = $ocr->extractAmountFromImage($fullPath);
                $detectedAmount = (float) ($ocrRes['amount'] ?? 0);
                if ($detectedAmount > 0 && ($request->boolean('read_abono_image') || $amount <= 0)) {
                    $amount = $detectedAmount;
                }
            }
        }

        $redirectParams = ['tab' => 'history'];
        if ($request->filled('q')) {
            $redirectParams['q'] = (string) $request->input('q');
        }
        if ($request->filled('desde')) {
            $redirectParams['desde'] = (string) $request->input('desde');
        }
        if ($request->filled('hasta')) {
            $redirectParams['hasta'] = (string) $request->input('hasta');
        }

        if ($request->boolean('read_abono_image')) {
            $redirectParams['abonar'] = $saleId;
            if (!$uploadedNew) {
                return redirect()->route('sales', $redirectParams)
                    ->with('notice', 'Selecciona una imagen del comprobante primero');
            }
            $request->session()->flash('abono_draft', [
                'amount' => $amount,
                'mode' => $mode,
                'image_url' => $imageUrl,
            ]);
            $msg = $detectedAmount > 0
                ? 'Monto detectado de la imagen: ' . Icons::money($detectedAmount) . '. Presiona Guardar abono para aplicarlo.'
                : 'Imagen cargada. Escribe el monto del abono y presiona Guardar abono.';
            return redirect()->route('sales', $redirectParams)->with('notice', $msg);
        }

        $updated = $store->updateSaleAbono($saleId, $amount, $mode, $imageUrl);

        if (!$updated) {
            return redirect()->route('sales', $redirectParams)
                ->with('notice', 'No se encontró la venta seleccionada');
        }

        $msg = $updated['status'] === 'Pago'
            ? 'Venta ' . $updated['code'] . ' actualizada: ¡Quedó en estado PAGO (Paz y salvo)!'
            : 'Abono actualizado en ' . $updated['code'] . ' · Abonado: ' . Icons::money($updated['paid']) . ' · Pendiente: ' . Icons::money($updated['debt']);

        return redirect()->route('sales', $redirectParams)->with('notice', $msg);
    }

    public function saleInvoice(Request $request, TodoFiestasStore $store, int $id)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $sale = $store->getSaleById($id);
        if (!$sale) {
            return redirect()->route('sales', ['tab' => 'history'])
                ->with('notice', 'No se encontró la factura de venta solicitada');
        }

        $settings = $store->getSettings();

        return view('modules.invoice', [
            'sale' => $sale,
            'settings' => $settings,
            'businessName' => $settings['business_name'] ?? 'Todo Fiestas Mariangel',
            'ownerName' => 'Milena',
            'location' => $settings['location'] ?? 'Salazar, Norte de Santander',
            'autoPrint' => $request->boolean('print', true),
        ]);
    }

    public function customers(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'customers');
        $allCustomers = $store->getCustomers();
        $search = trim((string) $request->query('q', ''));

        $filtered = array_values(array_filter($allCustomers, function (array $c) use ($search) {
            $q = mb_strtolower($search);
            return $q === ''
                || str_contains(mb_strtolower($c['name']), $q)
                || str_contains(mb_strtolower($c['phone']), $q)
                || str_contains(mb_strtolower($c['document']), $q);
        }));

        $editCustomer = null;
        if ($request->filled('editar')) {
            $editId = (int) $request->query('editar');
            foreach ($allCustomers as $c) {
                if ((int) $c['id'] === $editId) {
                    $editCustomer = $c;
                    break;
                }
            }
        }

        return view('modules.customers', array_merge($shared, [
            'search' => $search,
            'customers' => $filtered,
            'editCustomer' => $editCustomer,
            'openCustomerModal' => $request->query('modal') === 'cliente' || $editCustomer !== null,
        ]));
    }

    public function saveCustomer(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $store->saveCustomer([
            'id' => $id,
            'name' => trim((string) $request->input('name', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'document' => trim((string) $request->input('document', '')),
        ]);

        return redirect()->route('customers')
            ->with('notice', $id ? 'Cliente actualizado en la base de datos' : 'Cliente registrado en la base de datos');
    }

    public function deleteCustomer(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $store->deleteCustomer((int) $request->input('id', 0));
        return redirect()->route('customers')->with('notice', 'Cliente eliminado correctamente');
    }

    public function suppliers(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'suppliers');
        $allInvoices = $store->getSupplierInvoices();
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('estado', 'Todos los pagos');

        $pendingItems = array_values(array_filter($allInvoices, fn ($r) => $r['status'] === 'Pendiente'));
        $paidItems = array_values(array_filter($allInvoices, fn ($r) => $r['status'] === 'Pagado'));
        $pendingSum = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $pendingItems));
        $paidSum = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $paidItems));

        $filtered = array_values(array_filter($allInvoices, function (array $r) use ($search, $statusFilter) {
            $q = mb_strtolower($search);
            $matchSearch = $q === ''
                || str_contains(mb_strtolower($r['supplier']), $q)
                || str_contains(mb_strtolower($r['invoice']), $q)
                || str_contains(mb_strtolower($r['contact']), $q);
            $matchStatus = $statusFilter === 'Todos los pagos'
                || ($statusFilter === 'Pendientes' && $r['status'] === 'Pendiente')
                || ($statusFilter === 'Pagados' && $r['status'] === 'Pagado');
            return $matchSearch && $matchStatus;
        }));

        $detailSupplier = null;
        if ($request->filled('detalle')) {
            $detId = (int) $request->query('detalle');
            foreach ($allInvoices as $s) {
                if ((int) $s['id'] === $detId) {
                    $detailSupplier = $s;
                    break;
                }
            }
        }

        $editAbonoSupplier = null;
        if ($request->filled('abonar')) {
            $abId = (int) $request->query('abonar');
            foreach ($allInvoices as $s) {
                if ((int) $s['id'] === $abId) {
                    $editAbonoSupplier = $s;
                    break;
                }
            }
        }

        if ($request->boolean('limpiar_borrador')) {
            $request->session()->forget('tfm_supplier_draft');
        }

        $supplierDraft = (array) $request->session()->get('tfm_supplier_draft', []);

        return view('modules.suppliers', array_merge($shared, [
            'search' => $search,
            'statusFilter' => $statusFilter,
            'suppliers' => $filtered,
            'suppliersCatalog' => $store->getProveedoresCatalog(),
            'pendingCount' => count($pendingItems),
            'paidCount' => count($paidItems),
            'pendingSum' => $pendingSum,
            'paidSum' => $paidSum,
            'nextDue' => !empty($pendingItems) ? end($pendingItems)['due_date'] : 'Al día',
            'openSupplierModal' => $request->query('modal') === 'factura',
            'detailSupplier' => $detailSupplier,
            'editAbonoSupplier' => $editAbonoSupplier,
            'supplierDraft' => $supplierDraft,
        ]));
    }

    public function saveSupplier(Request $request, TodoFiestasStore $store, ReceiptOcrService $ocr): RedirectResponse
    {
        $draft = (array) $request->session()->get('tfm_supplier_draft', []);

        $supplier = trim((string) $request->input('supplier', $draft['supplier'] ?? ''));
        $phone = trim((string) $request->input('phone', $draft['phone'] ?? ''));
        $document = trim((string) $request->input('document', $draft['document'] ?? ''));
        $invoice = trim((string) $request->input('invoice', $draft['invoice'] ?? ''));
        $date = trim((string) $request->input('date', $draft['date'] ?? ''));
        $dueDate = trim((string) $request->input('due_date', $draft['due_date'] ?? ''));
        $rawCredit = trim((string) $request->input('credit_amount', ''));
        $rawCash = trim((string) $request->input('cash_amount', ''));
        $creditAmount = $rawCredit !== '' ? $this->parseMoney($rawCredit) : (float) ($draft['credit_amount'] ?? 0);
        $cashAmount = $rawCash !== '' ? $this->parseMoney($rawCash) : (float) ($draft['cash_amount'] ?? 0);
        $imageUrl = (string) ($draft['image_url'] ?? '');

        if ($request->boolean('remove_supplier_image')) {
            $draft['image_url'] = '';
            $request->session()->put('tfm_supplier_draft', $draft);
            return redirect()->route('suppliers', ['modal' => 'factura'])
                ->with('notice', 'Imagen de la factura quitada');
        }

        $uploadedNewImage = false;
        $ocrData = [];
        if ($request->hasFile('invoice_image')) {
            $file = $request->file('invoice_image');
            if ($file && $file->isValid()) {
                $destDir = public_path('comprobantes');
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0775, true);
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $safeExt = in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'bmp'], true) ? $ext : 'png';
                $fileName = 'prov_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $safeExt;
                $file->move($destDir, $fileName);
                $fullPath = $destDir . DIRECTORY_SEPARATOR . $fileName;

                $imageUrl = 'comprobantes/' . $fileName;
                $uploadedNewImage = true;
                $ocrData = $ocr->extractSupplierInvoiceData($fullPath);

                if (!empty($ocrData['supplier']) && ($request->boolean('read_supplier_image') || $supplier === '')) {
                    $supplier = $ocrData['supplier'];
                }
                if (!empty($ocrData['phone']) && ($request->boolean('read_supplier_image') || $phone === '')) {
                    $phone = $ocrData['phone'];
                }
                if (!empty($ocrData['document']) && ($request->boolean('read_supplier_image') || $document === '')) {
                    $document = $ocrData['document'];
                }
                if (!empty($ocrData['invoice']) && ($request->boolean('read_supplier_image') || $invoice === '')) {
                    $invoice = $ocrData['invoice'];
                }
                if (!empty($ocrData['date']) && ($request->boolean('read_supplier_image') || $date === '')) {
                    $date = $ocrData['date'];
                }
                if (!empty($ocrData['due_date']) && ($request->boolean('read_supplier_image') || $dueDate === '')) {
                    $dueDate = $ocrData['due_date'];
                }
                if (($ocrData['credit_amount'] ?? 0) > 0 && ($request->boolean('read_supplier_image') || $creditAmount <= 0)) {
                    $creditAmount = (float) $ocrData['credit_amount'];
                }
                if (($ocrData['cash_amount'] ?? 0) > 0 && ($request->boolean('read_supplier_image') || $cashAmount <= 0)) {
                    $cashAmount = (float) $ocrData['cash_amount'];
                }
            }
        }

        // Si el proveedor coincide con uno del catálogo y faltan teléfono o documento, autocompletarlos
        if ($supplier !== '' && ($phone === '' || $document === '')) {
            foreach ($store->getProveedoresCatalog() as $catProv) {
                if (mb_strtolower($catProv['name']) === mb_strtolower($supplier)) {
                    if ($phone === '' && !empty($catProv['phone'])) {
                        $phone = $catProv['phone'];
                    }
                    if ($document === '' && !empty($catProv['document'])) {
                        $document = $catProv['document'];
                    }
                    break;
                }
            }
        }

        $draft = [
            'supplier' => $supplier,
            'phone' => $phone,
            'document' => $document,
            'credit_amount' => $creditAmount,
            'cash_amount' => $cashAmount,
            'invoice' => $invoice,
            'date' => $date,
            'due_date' => $dueDate,
            'image_url' => $imageUrl,
        ];
        $request->session()->put('tfm_supplier_draft', $draft);

        if ($request->boolean('read_supplier_image')) {
            if (!$uploadedNewImage) {
                return redirect()->route('suppliers', ['modal' => 'factura'])
                    ->with('notice', 'Selecciona primero la imagen de la factura para extraer los datos');
            }

            $detectedFields = [];
            if (!empty($ocrData['supplier'])) {
                $detectedFields[] = 'Nombre';
            }
            if (!empty($ocrData['document'])) {
                $detectedFields[] = 'Documento';
            }
            if (!empty($ocrData['phone'])) {
                $detectedFields[] = 'Teléfono';
            }
            if (!empty($ocrData['invoice'])) {
                $detectedFields[] = 'Factura';
            }
            if (($ocrData['credit_amount'] ?? 0) > 0 || ($ocrData['cash_amount'] ?? 0) > 0) {
                $detectedFields[] = 'Monto';
            }

            $msg = !empty($detectedFields)
                ? 'Datos extraídos de la imagen (' . implode(', ', $detectedFields) . '). Revisa o completa los campos y guarda.'
                : 'Imagen cargada. Completa o verifica los datos en el formulario.';

            return redirect()->route('suppliers', ['modal' => 'factura'])->with('notice', $msg);
        }

        $totalAmount = $creditAmount + $cashAmount;
        if ($totalAmount <= 0 && $request->filled('amount')) {
            $totalAmount = $this->parseMoney($request->input('amount'));
        }

        $type = $creditAmount > 0 ? 'Crédito' : 'Contado';

        $store->saveSupplierInvoice([
            'supplier' => $supplier !== '' ? $supplier : 'Proveedor general',
            'phone' => $phone,
            'document' => $document,
            'invoice' => $invoice,
            'date' => $date,
            'type' => $type,
            'due_date' => $dueDate,
            'credit_amount' => $creditAmount,
            'cash_amount' => $cashAmount,
            'amount' => $totalAmount,
            'image_url' => $imageUrl,
        ]);

        $request->session()->forget('tfm_supplier_draft');

        return redirect()->route('suppliers')->with('notice', 'Factura y proveedor guardados en la base de datos');
    }

    public function paySupplier(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $updated = $store->updateSupplierAbono($id, 0, 'pay_all');
        $code = $updated['invoice'] ?? $store->markSupplierInvoicePaid($id);
        return redirect()->route('suppliers')->with('notice', 'Factura ' . $code . ' marcada como pagada');
    }

    public function saveSupplierAbono(Request $request, TodoFiestasStore $store, ReceiptOcrService $ocr): RedirectResponse
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $facturaId = (int) $request->input('id', 0);
        $mode = (string) $request->input('mode', 'add');
        if (!in_array($mode, ['add', 'subtract', 'set_total', 'pay_all'], true)) {
            $mode = 'add';
        }

        $rawAmount = (string) $request->input('amount', '0');
        $amount = $this->parseMoney($rawAmount);
        $imageUrl = trim((string) $request->input('current_image_url', ''));
        $uploadedNew = false;
        $detectedAmount = 0.0;

        if ($request->hasFile('abono_image')) {
            $file = $request->file('abono_image');
            if ($file && $file->isValid()) {
                $destDir = public_path('comprobantes');
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0775, true);
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $safeExt = in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'bmp'], true) ? $ext : 'png';
                $fileName = 'abono_p_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $safeExt;
                $file->move($destDir, $fileName);
                $fullPath = $destDir . DIRECTORY_SEPARATOR . $fileName;

                $imageUrl = 'comprobantes/' . $fileName;
                $uploadedNew = true;
                $ocrRes = $ocr->extractAmountFromImage($fullPath);
                $detectedAmount = (float) ($ocrRes['amount'] ?? 0);
                if ($detectedAmount > 0 && ($request->boolean('read_abono_image') || $amount <= 0)) {
                    $amount = $detectedAmount;
                }
            }
        }

        $redirectParams = [];
        if ($request->filled('q')) {
            $redirectParams['q'] = (string) $request->input('q');
        }
        if ($request->filled('estado')) {
            $redirectParams['estado'] = (string) $request->input('estado');
        }

        if ($request->boolean('read_abono_image')) {
            $redirectParams['abonar'] = $facturaId;
            if (!$uploadedNew) {
                return redirect()->route('suppliers', $redirectParams)
                    ->with('notice', 'Selecciona primero la imagen del comprobante de abono');
            }
            $request->session()->flash('supplier_abono_draft', [
                'amount' => $amount,
                'mode' => $mode,
                'image_url' => $imageUrl,
            ]);
            $msg = $detectedAmount > 0
                ? 'Monto detectado de la imagen: ' . Icons::money($detectedAmount) . '. Presiona Guardar abono para aplicarlo.'
                : 'Imagen cargada. Escribe el monto del abono y presiona Guardar abono.';
            return redirect()->route('suppliers', $redirectParams)->with('notice', $msg);
        }

        $updated = $store->updateSupplierAbono($facturaId, $amount, $mode, $imageUrl);
        if (!$updated) {
            return redirect()->route('suppliers', $redirectParams)
                ->with('notice', 'No se encontró la factura de proveedor seleccionada');
        }

        $msg = $updated['status'] === 'Pagado'
            ? 'Factura ' . $updated['invoice'] . ' actualizada: ¡Quedó Pagada (Paz y salvo)!'
            : 'Abono actualizado en factura ' . $updated['invoice'] . ' · Abonado: ' . Icons::money($updated['paid']) . ' · Debe: ' . Icons::money($updated['debt']);

        return redirect()->route('suppliers', $redirectParams)->with('notice', $msg);
    }

    public function expenses(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'expenses');
        $now = $shared['now'];
        $allExpenses = $store->getExpenses();
        $search = trim((string) $request->query('q', ''));
        $concept = (string) $request->query('concepto', 'Todos los conceptos');
        $dateFrom = trim((string) $request->query('desde', ''));
        $dateTo = trim((string) $request->query('hasta', ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $defaultConcepts = ['Servicios', 'Arriendo', 'Transporte', 'Papelería'];
        $dbConcepts = array_values(array_unique(array_map(fn ($e) => $e['concept'], $allExpenses)));
        $concepts = array_values(array_unique(array_merge($defaultConcepts, $dbConcepts)));

        $todayExpenses = array_values(array_filter($allExpenses, fn ($e) => !empty($e['today'])));
        $monthExpenses = array_values(array_filter(
            $allExpenses,
            fn ($e) => (int) ($e['month'] ?? 0) === (int) $now->month && (int) ($e['year'] ?? 0) === (int) $now->year
        ));
        $todaySum = array_sum(array_map(fn ($e) => (float) ($e['total'] ?? 0), $todayExpenses));
        $monthSum = array_sum(array_map(fn ($e) => (float) ($e['total'] ?? 0), $monthExpenses));

        $filtered = array_values(array_filter($allExpenses, function (array $e) use ($search, $concept, $dateFrom, $dateTo) {
            $q = mb_strtolower($search);
            $matchSearch = $q === ''
                || str_contains(mb_strtolower($e['description']), $q)
                || str_contains(mb_strtolower($e['concept']), $q)
                || str_contains(mb_strtolower($e['user_name']), $q);
            $matchConcept = $concept === 'Todos los conceptos' || $e['concept'] === $concept;
            $expDate = (string) ($e['iso_date'] ?? '');
            $matchFrom = $dateFrom === '' || ($expDate !== '' && $expDate >= $dateFrom);
            $matchTo = $dateTo === '' || ($expDate !== '' && $expDate <= $dateTo);
            return $matchSearch && $matchConcept && $matchFrom && $matchTo;
        }));
        $rangeTotal = array_sum(array_map(fn ($e) => (float) ($e['total'] ?? 0), $filtered));

        return view('modules.expenses', array_merge($shared, [
            'search' => $search,
            'concept' => $concept,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'rangeTotal' => $rangeTotal,
            'concepts' => $concepts,
            'expenses' => $filtered,
            'todayCount' => count($todayExpenses),
            'monthCount' => count($monthExpenses),
            'todaySum' => $todaySum,
            'monthSum' => $monthSum,
            'fullMonth' => Icons::monthName((int) $now->month),
            'openExpenseModal' => $request->query('modal') === 'gasto',
        ]));
    }

    public function saveExpense(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('auth.login.form');
        }

        $store->saveExpense([
            'date' => (string) $request->input('date', ''),
            'concept' => trim((string) $request->input('concept', 'Servicios')) ?: 'Servicios',
            'description' => trim((string) $request->input('description', '')),
            'total' => $this->parseMoney($request->input('total')),
        ], (int) ($user['id'] ?? 0));

        return redirect()->route('expenses')->with('notice', 'Gasto operativo guardado en la base de datos');
    }

    public function reports(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'reports');
        $allSales = $store->getSales();
        $allExpenses = $store->getExpenses();

        $activeTab = (string) $request->query('tipo', 'Ventas');
        $validTabs = ['Ventas', 'Productos más vendidos', 'Gastos', 'Balance'];
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'Ventas';
        }

        $dateFrom = trim((string) $request->query('desde', ''));
        $dateTo = trim((string) $request->query('hasta', ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $sales = array_values(array_filter($allSales, function (array $s) use ($dateFrom, $dateTo) {
            $d = (string) ($s['iso_date'] ?? '');
            $okFrom = $dateFrom === '' || ($d !== '' && $d >= $dateFrom);
            $okTo = $dateTo === '' || ($d !== '' && $d <= $dateTo);
            return $okFrom && $okTo;
        }));

        $expenses = array_values(array_filter($allExpenses, function (array $e) use ($dateFrom, $dateTo) {
            $d = (string) ($e['iso_date'] ?? '');
            $okFrom = $dateFrom === '' || ($d !== '' && $d >= $dateFrom);
            $okTo = $dateTo === '' || ($d !== '' && $d <= $dateTo);
            return $okFrom && $okTo;
        }));

        $salesTotal = array_sum(array_map(fn ($s) => (float) ($s['total'] ?? 0), $sales));
        $salesCount = count($sales);
        $avgSale = $salesCount > 0 ? (int) round($salesTotal / $salesCount) : 0;
        $expensesTotal = array_sum(array_map(fn ($e) => (float) ($e['total'] ?? 0), $expenses));
        $netBalance = $salesTotal - $expensesTotal;

        $maxSale = null;
        $minSale = null;
        $totalUnitsSold = 0;
        $byMethod = [];
        foreach ($sales as $s) {
            $tot = (float) ($s['total'] ?? 0);
            $totalUnitsSold += (int) ($s['items_count'] ?? 0);
            if ($maxSale === null || $tot > (float) $maxSale['total']) {
                $maxSale = $s;
            }
            if ($minSale === null || $tot < (float) $minSale['total']) {
                $minSale = $s;
            }
            $m = (string) ($s['method'] ?? 'Efectivo');
            if (!isset($byMethod[$m])) {
                $byMethod[$m] = ['count' => 0, 'total' => 0.0];
            }
            $byMethod[$m]['count']++;
            $byMethod[$m]['total'] += $tot;
        }

        $xs = [0, 80, 160, 240, 320, 400, 480, 560, 640, 700];
        $points = $this->buildReportCurve($xs, $activeTab, $sales, $expenses);

        $detailModal = trim((string) $request->query('detalle', ''));
        if (!in_array($detailModal, ['ventas', 'promedio', 'balance'], true)) {
            $detailModal = '';
        }

        return view('modules.reports', array_merge($shared, [
            'tabs' => $validTabs,
            'activeTab' => $activeTab,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filteredSales' => $sales,
            'filteredExpenses' => $expenses,
            'salesTotal' => $salesTotal,
            'salesCount' => $salesCount,
            'avgSale' => $avgSale,
            'expensesTotal' => $expensesTotal,
            'netBalance' => $netBalance,
            'maxSale' => $maxSale,
            'minSale' => $minSale,
            'totalUnitsSold' => $totalUnitsSold,
            'byMethod' => $byMethod,
            'detailModal' => $detailModal,
            'points' => $points,
            'topProducts' => $store->getTopProducts(5, $dateFrom, $dateTo),
            'fullMonth' => ucfirst(Icons::monthName((int) $shared['now']->month)),
            'shortMonth' => Icons::shortMonthName((int) $shared['now']->month),
        ]));
    }

    private function buildReportCurve(array $xs, string $tab, array $sales, array $expenses): array
    {
        $buckets = array_fill(0, count($xs), 0.0);
        if ($tab === 'Gastos') {
            foreach (array_reverse($expenses) as $i => $e) {
                $buckets[$i % count($xs)] += (float) $e['total'];
            }
        } elseif ($tab === 'Balance') {
            foreach (array_reverse($sales) as $i => $s) {
                $buckets[$i % count($xs)] += (float) $s['total'];
            }
            foreach (array_reverse($expenses) as $i => $e) {
                $buckets[$i % count($xs)] -= (float) $e['total'];
            }
        } else {
            foreach (array_reverse($sales) as $i => $s) {
                $buckets[$i % count($xs)] += (float) $s['total'];
            }
        }

        $maxVal = max(array_map('abs', $buckets));
        if ($maxVal <= 0) {
            return array_map(fn ($x) => [$x, 155], $xs);
        }

        $points = [];
        foreach ($xs as $idx => $x) {
            $ratio = max(0.0, $buckets[$idx]) / $maxVal;
            $y = (int) round(155 - ($ratio * 130));
            $points[] = [$x, $y];
        }
        return $points;
    }

    public function exportCsv(Request $request, TodoFiestasStore $store): StreamedResponse
    {
        $dateFrom = trim((string) $request->query('desde', ''));
        $dateTo = trim((string) $request->query('hasta', ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $sales = array_values(array_filter($store->getSales(), function (array $s) use ($dateFrom, $dateTo) {
            $d = (string) ($s['iso_date'] ?? '');
            $okFrom = $dateFrom === '' || ($d !== '' && $d >= $dateFrom);
            $okTo = $dateTo === '' || ($d !== '' && $d <= $dateTo);
            return $okFrom && $okTo;
        }));
        $filename = 'reporte-ventas-' . Carbon::now('America/Bogota')->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($sales) {
            echo "\xEF\xBB\xBF";
            echo "Venta,Fecha,Hora,Cliente,Vendedor,Metodo,Productos,Total\n";
            $sum = 0;
            foreach ($sales as $s) {
                $sum += (float) ($s['total'] ?? 0);
                echo sprintf(
                    "%s,\"%s\",\"%s\",\"%s\",\"%s\",%s,%d,%.2f\n",
                    $s['id'],
                    $s['date'],
                    $s['time'],
                    str_replace('"', '""', $s['customer']),
                    str_replace('"', '""', $s['seller'] ?? ''),
                    $s['method'],
                    (int) $s['items_count'],
                    (float) $s['total']
                );
            }
            echo sprintf("TOTAL,,,,,,,%.2f\n", $sum);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function users(Request $request, TodoFiestasStore $store)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('auth.login.form');
        }

        $shared = $this->sharedViewData($request, $store, 'users');
        $allUsers = $shared['activeUsers'];
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('rol', 'Todos los roles');

        $filtered = array_values(array_filter($allUsers, function (array $u) use ($search, $roleFilter) {
            $q = mb_strtolower($search);
            $matchSearch = $q === ''
                || str_contains(mb_strtolower($u['name']), $q)
                || str_contains(mb_strtolower($u['email']), $q);
            $matchRole = $roleFilter === 'Todos los roles' || $u['role'] === $roleFilter;
            return $matchSearch && $matchRole;
        }));

        $editUser = null;
        if ($request->filled('editar')) {
            $editId = (int) $request->query('editar');
            foreach ($allUsers as $u) {
                if ((int) $u['id'] === $editId) {
                    $editUser = $u;
                    break;
                }
            }
        }

        return view('modules.users', array_merge($shared, [
            'search' => $search,
            'roleFilter' => $roleFilter,
            'users' => $filtered,
            'editUser' => $editUser,
            'openUserModal' => $request->query('modal') === 'usuario' || $editUser !== null,
        ]));
    }

    public function saveUser(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $p1 = (string) $request->input('password', '');
        $p2 = (string) $request->input('password_confirm', '');
        if ($p1 !== $p2) {
            return redirect()->route('users', $id ? ['editar' => $id] : ['modal' => 'usuario'])
                ->with('notice', 'Las contraseñas no coinciden');
        }
        if ($id === 0 && $p1 === '') {
            return redirect()->route('users', ['modal' => 'usuario'])
                ->with('notice', 'Ingresa una contraseña para el nuevo usuario');
        }

        try {
            $store->saveUser([
                'id' => $id,
                'name' => trim((string) $request->input('name', '')),
                'email' => trim((string) $request->input('email', '')),
                'role' => $request->input('role') === 'Administrador' ? 'Administrador' : 'Empleado',
                'password' => $p1,
            ]);
        } catch (QueryException) {
            return redirect()->route('users', $id ? ['editar' => $id] : ['modal' => 'usuario'])
                ->with('notice', 'Ese correo electrónico ya está registrado');
        }

        return redirect()->route('users')
            ->with('notice', $id ? 'Usuario actualizado en la base de datos' : 'Usuario creado en la base de datos');
    }

    public function deleteUser(Request $request, TodoFiestasStore $store): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $current = $this->currentUser($request);
        if ($current && (int) ($current['id'] ?? 0) === $id) {
            return redirect()->route('users')
                ->with('notice', 'No puedes eliminar el usuario con el que tienes la sesión activa');
        }

        try {
            $store->deleteUser($id);
        } catch (QueryException) {
            return redirect()->route('users')
                ->with('notice', 'No se puede eliminar este usuario porque tiene ventas o gastos asociados');
        }

        return redirect()->route('users')->with('notice', 'Usuario eliminado de la base de datos');
    }

    private function cleanBackUrl(Request $request): string
    {
        $back = (string) $request->input('redirect_to', url()->previous() ?: route('dashboard'));
        $parsed = parse_url($back);
        $path = ($parsed['scheme'] ?? '')
            ? ($parsed['scheme'] . '://' . ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '') . ($parsed['path'] ?? ''))
            : ($parsed['path'] ?? route('dashboard'));
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);
            unset($queryParams['modal']);
            if (!empty($queryParams)) {
                return $path . '?' . http_build_query($queryParams);
            }
        }
        return $path;
    }

    private function verifyStoredPassword(string $plain, string $stored): bool
    {
        if ($stored === '') {
            return false;
        }
        if (hash_equals($stored, $plain)) {
            return true;
        }
        if (strlen($stored) === 64 && ctype_xdigit($stored)) {
            return hash_equals(strtolower($stored), hash('sha256', $plain));
        }
        if (strlen($stored) === 40 && ctype_xdigit($stored)) {
            return hash_equals(strtolower($stored), sha1($plain));
        }
        if (strlen($stored) === 32 && ctype_xdigit($stored)) {
            return hash_equals(strtolower($stored), md5($plain));
        }
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$2b$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plain, $stored);
        }
        return false;
    }

    private function parseMoney(mixed $raw): float
    {
        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }
        if (preg_match('/^[^\d]*([\d.]+),(\d{1,2})$/', $str, $m)) {
            $intPart = preg_replace('/\D/', '', $m[1]);
            return max(0.0, (float) ($intPart . '.' . $m[2]));
        }
        if (preg_match('/^\$?\s*\d{1,3}(\.\d{3})+$/', $str)) {
            return max(0.0, (float) preg_replace('/\D/', '', $str));
        }
        $clean = preg_replace('/[^\d.]/', '', $str);
        return max(0.0, (float) $clean);
    }
}
