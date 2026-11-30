<?php

namespace App\Services;

use App\Support\Icons;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TodoFiestasStore
{
    private string $settingsPath;

    public function __construct()
    {
        $this->settingsPath = storage_path('app/todofiestas_settings.json');
    }

    public function getSettings(): array
    {
        $defaults = [
            'business_name' => 'Todo Fiestas Mariangel',
            'location' => 'Salazar, Norte de Santander',
            'default_min_stock' => 10,
            'sale_methods' => [],
            'sale_credits' => [],
            'supplier_invoices_meta' => [],
        ];

        if (!file_exists($this->settingsPath)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->settingsPath), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public function saveSettings(array $settings): void
    {
        $current = $this->getSettings();
        $merged = array_merge($current, $settings);
        $dir = dirname($this->settingsPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(
            $this->settingsPath,
            json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function getUsers(): array
    {
        $rows = DB::table('usuarios')
            ->orderBy('id_usuario', 'asc')
            ->get();

        return $rows->map(fn ($u) => [
            'id' => (int) $u->id_usuario,
            'name' => (string) $u->nombre,
            'email' => (string) $u->correo,
            'username' => (string) $u->correo,
            'password' => (string) $u->contrasena,
            'role' => (string) $u->rol,
            'status' => 'Activo',
        ])->all();
    }

    public function findUserForLogin(string $identifier): ?array
    {
        $clean = mb_strtolower(trim($identifier));
        if ($clean === '') {
            return null;
        }

        $row = DB::table('usuarios')
            ->whereRaw('LOWER(correo) = ?', [$clean])
            ->orWhereRaw('LOWER(nombre) = ?', [$clean])
            ->first();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row->id_usuario,
            'name' => (string) $row->nombre,
            'email' => (string) $row->correo,
            'username' => (string) $row->correo,
            'password' => (string) $row->contrasena,
            'role' => (string) $row->rol,
            'status' => 'Activo',
        ];
    }

    public function findUserById(int $id): ?array
    {
        $row = DB::table('usuarios')->where('id_usuario', $id)->first();
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row->id_usuario,
            'name' => (string) $row->nombre,
            'email' => (string) $row->correo,
            'username' => (string) $row->correo,
            'password' => (string) $row->contrasena,
            'role' => (string) $row->rol,
            'status' => 'Activo',
        ];
    }

    public function saveUser(array $payload): int
    {
        $id = (int) ($payload['id'] ?? 0);
        $data = [
            'nombre' => $payload['name'],
            'correo' => $payload['email'],
            'rol' => ($payload['role'] ?? 'Empleado') === 'Administrador' ? 'Administrador' : 'Empleado',
        ];

        $rawPass = (string) ($payload['password'] ?? '');
        $hashedPass = (strlen($rawPass) === 64 && ctype_xdigit($rawPass))
            ? strtolower($rawPass)
            : ($rawPass !== '' ? hash('sha256', $rawPass) : '');

        if ($id > 0) {
            if ($hashedPass !== '') {
                $data['contrasena'] = $hashedPass;
            }
            DB::table('usuarios')->where('id_usuario', $id)->update($data);
            return $id;
        }

        $data['contrasena'] = $hashedPass;
        return (int) DB::table('usuarios')->insertGetId($data);
    }

    public function deleteUser(int $id): void
    {
        DB::table('usuarios')->where('id_usuario', $id)->delete();
    }

    public function getCategoryNames(): array
    {
        return DB::table('categorias')
            ->orderBy('nombre', 'asc')
            ->pluck('nombre')
            ->map(fn ($c) => (string) $c)
            ->all();
    }

    public function saveCategory(string $name, ?string $description = null): array
    {
        $cleanName = trim($name);
        $cleanDesc = $description !== null && trim($description) !== '' ? mb_substr(trim($description), 0, 255) : null;

        $existing = DB::table('categorias')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($cleanName)])
            ->first();

        if ($existing) {
            if ($cleanDesc !== null) {
                DB::table('categorias')
                    ->where('id_categoria', $existing->id_categoria)
                    ->update(['descripcion' => $cleanDesc]);
            }
            return ['id' => (int) $existing->id_categoria, 'created' => false, 'name' => (string) $existing->nombre];
        }

        $id = (int) DB::table('categorias')->insertGetId([
            'nombre' => mb_substr($cleanName, 0, 100),
            'descripcion' => $cleanDesc,
        ]);

        return ['id' => $id, 'created' => true, 'name' => $cleanName];
    }

    public function findProductByCode(string $code): ?array
    {
        $clean = trim($code);
        if ($clean === '') {
            return null;
        }

        $p = DB::table('productos as p')
            ->leftJoin('categorias as c', 'p.id_categoria', '=', 'c.id_categoria')
            ->select('p.*', 'c.nombre as categoria_nombre')
            ->where('p.codigo_barras', $clean)
            ->first();

        if (!$p) {
            return null;
        }

        return [
            'id' => (int) $p->id_producto,
            'code' => (string) ($p->codigo_barras ?? ''),
            'name' => (string) $p->nombre,
            'category' => (string) ($p->categoria_nombre ?? 'Sin categoría'),
            'id_categoria' => $p->id_categoria ? (int) $p->id_categoria : null,
            'price' => (float) $p->precio,
            'stock' => (int) $p->stock,
            'min_stock' => (int) $p->stock_minimo,
        ];
    }

    public function ensureCategory(string $name): ?int
    {
        $clean = trim($name);
        if ($clean === '') {
            return null;
        }

        $existing = DB::table('categorias')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($clean)])
            ->first();

        if ($existing) {
            return (int) $existing->id_categoria;
        }

        return (int) DB::table('categorias')->insertGetId([
            'nombre' => $clean,
            'descripcion' => null,
        ]);
    }

    public function getProducts(): array
    {
        $rows = DB::table('productos as p')
            ->leftJoin('categorias as c', 'p.id_categoria', '=', 'c.id_categoria')
            ->select('p.*', 'c.nombre as categoria_nombre')
            ->orderBy('p.id_producto', 'desc')
            ->get();

        return $rows->map(fn ($p) => [
            'id' => (int) $p->id_producto,
            'code' => (string) ($p->codigo_barras ?? ''),
            'name' => (string) $p->nombre,
            'category' => (string) ($p->categoria_nombre ?? 'Sin categoría'),
            'id_categoria' => $p->id_categoria ? (int) $p->id_categoria : null,
            'price' => (float) $p->precio,
            'stock' => (int) $p->stock,
            'min_stock' => (int) $p->stock_minimo,
        ])->all();
    }

    public function saveProduct(array $payload, int $userId): int
    {
        return DB::transaction(function () use ($payload, $userId) {
            $id = (int) ($payload['id'] ?? 0);
            $catId = $this->ensureCategory((string) ($payload['category'] ?? ''));
            $newStock = max(0, (int) ($payload['stock'] ?? 0));
            $code = trim((string) ($payload['code'] ?? ''));

            $row = [
                'codigo_barras' => $code !== '' ? $code : null,
                'nombre' => $payload['name'],
                'id_categoria' => $catId,
                'precio' => (float) ($payload['price'] ?? 0),
                'stock' => $newStock,
                'stock_minimo' => max(0, (int) ($payload['min_stock'] ?? 0)),
            ];

            $validUserId = $this->resolveValidUserId($userId);
            $nowStr = Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

            if ($id > 0) {
                $prev = DB::table('productos')->where('id_producto', $id)->first();
                DB::table('productos')->where('id_producto', $id)->update($row);

                if ($prev && $validUserId) {
                    $diff = $newStock - (int) $prev->stock;
                    if ($diff !== 0) {
                        DB::table('movimientos_inventario')->insert([
                            'id_producto' => $id,
                            'id_usuario' => $validUserId,
                            'tipo_movimiento' => $diff > 0 ? 'Entrada' : 'Salida',
                            'cantidad' => abs($diff),
                            'fecha' => $nowStr,
                            'observacion' => 'Ajuste desde inventario',
                        ]);
                    }
                }
                return $id;
            }

            $newId = (int) DB::table('productos')->insertGetId($row);
            if ($newStock > 0 && $validUserId) {
                DB::table('movimientos_inventario')->insert([
                    'id_producto' => $newId,
                    'id_usuario' => $validUserId,
                    'tipo_movimiento' => 'Entrada',
                    'cantidad' => $newStock,
                    'fecha' => $nowStr,
                    'observacion' => 'Inventario inicial',
                ]);
            }

            return $newId;
        });
    }

    public function deleteProduct(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('movimientos_inventario')->where('id_producto', $id)->delete();
            DB::table('productos')->where('id_producto', $id)->delete();
        });
    }

    public function getCustomers(): array
    {
        $rows = DB::table('clientes')
            ->orderBy('id_cliente', 'desc')
            ->get();

        return $rows->map(fn ($c) => [
            'id' => (int) $c->id_cliente,
            'name' => (string) $c->nombre,
            'phone' => (string) ($c->telefono ?? ''),
            'document' => (string) ($c->cedula ?? $c->correo ?? ''),
        ])->all();
    }

    public function saveCustomer(array $payload): int
    {
        $id = (int) ($payload['id'] ?? 0);
        $doc = trim((string) ($payload['document'] ?? ''));
        $row = [
            'nombre' => $payload['name'],
            'telefono' => $payload['phone'] !== '' ? $payload['phone'] : null,
            'cedula' => $doc !== '' ? $doc : null,
        ];

        if ($id > 0) {
            DB::table('clientes')->where('id_cliente', $id)->update($row);
            return $id;
        }

        return (int) DB::table('clientes')->insertGetId($row);
    }

    public function deleteCustomer(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('ventas')->where('id_cliente', $id)->update(['id_cliente' => null]);
            DB::table('clientes')->where('id_cliente', $id)->delete();
        });
    }

    public function getSales(): array
    {
        $settings = $this->getSettings();
        $methodsMap = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $creditsMap = is_array($settings['sale_credits'] ?? null) ? $settings['sale_credits'] : [];
        $todayIso = Carbon::now('America/Bogota')->toDateString();

        $rows = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'v.id_cliente', '=', 'c.id_cliente')
            ->leftJoin('usuarios as u', 'v.id_usuario', '=', 'u.id_usuario')
            ->leftJoin('detalle_venta as dv', 'v.id_venta', '=', 'dv.id_venta')
            ->select(
                'v.id_venta',
                'v.id_cliente',
                'v.id_usuario',
                'v.fecha',
                'v.total',
                'c.nombre as cliente_nombre',
                'u.nombre as usuario_nombre',
                DB::raw('COALESCE(SUM(dv.cantidad), 0) as total_items')
            )
            ->groupBy('v.id_venta', 'v.id_cliente', 'v.id_usuario', 'v.fecha', 'v.total', 'c.nombre', 'u.nombre')
            ->orderBy('v.fecha', 'desc')
            ->orderBy('v.id_venta', 'desc')
            ->get();

        return $rows->map(function ($s) use ($methodsMap, $creditsMap, $todayIso) {
            $dt = $s->fecha ? Carbon::parse($s->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $shortDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month);
            $timeFormatted = $dt->format('h:i') . ($dt->format('A') === 'AM' ? ' a. m.' : ' p. m.');
            $code = 'V-' . str_pad((string) $s->id_venta, 4, '0', STR_PAD_LEFT);
            $total = (float) $s->total;
            $method = (string) ($methodsMap[(string) $s->id_venta] ?? 'Efectivo');
            $creditInfo = $this->resolveSaleCreditInfo((int) $s->id_venta, $total, $method, $creditsMap[(string) $s->id_venta] ?? null);

            return [
                'raw_id' => (int) $s->id_venta,
                'id' => $code,
                'date' => $shortDate,
                'time' => $timeFormatted,
                'iso_date' => $dt->toDateString(),
                'month' => (int) $dt->month,
                'year' => (int) $dt->year,
                'day_of_week_iso' => (int) $dt->dayOfWeekIso,
                'day' => (int) $dt->day,
                'customer' => (string) ($s->cliente_nombre ?: 'Cliente general'),
                'seller' => (string) ($s->usuario_nombre ?: ''),
                'items_count' => (int) $s->total_items,
                'method' => $creditInfo['formatted_method'],
                'total' => $total,
                'is_credit' => $creditInfo['is_credit'],
                'credit_type' => $creditInfo['type'],
                'paid_amount' => $creditInfo['paid'],
                'debt_amount' => $creditInfo['debt'],
                'payment_status' => $creditInfo['status'],
                'abonos' => $creditInfo['abonos'],
                'today' => $dt->toDateString() === $todayIso,
            ];
        })->all();
    }

    public function getSaleById(int $saleId): ?array
    {
        $row = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'v.id_cliente', '=', 'c.id_cliente')
            ->leftJoin('usuarios as u', 'v.id_usuario', '=', 'u.id_usuario')
            ->select(
                'v.id_venta',
                'v.id_cliente',
                'v.id_usuario',
                'v.fecha',
                'v.total',
                'c.nombre as cliente_nombre',
                'c.cedula as cliente_cedula',
                'c.telefono as cliente_telefono',
                'u.nombre as usuario_nombre'
            )
            ->where('v.id_venta', $saleId)
            ->first();

        if (!$row) {
            return null;
        }

        $itemsRows = DB::table('detalle_venta as dv')
            ->leftJoin('productos as p', 'dv.id_producto', '=', 'p.id_producto')
            ->select(
                'dv.id_producto',
                'dv.cantidad',
                'dv.precio_unitario',
                'dv.subtotal',
                'p.nombre as producto_nombre',
                'p.codigo_barras as producto_codigo'
            )
            ->where('dv.id_venta', $saleId)
            ->get();

        $items = $itemsRows->map(fn ($it) => [
            'id' => (int) $it->id_producto,
            'name' => (string) ($it->producto_nombre ?: ('Producto #' . $it->id_producto)),
            'code' => (string) ($it->producto_codigo ?? ''),
            'qty' => (int) $it->cantidad,
            'price' => (float) $it->precio_unitario,
            'subtotal' => (float) $it->subtotal,
        ])->all();

        $settings = $this->getSettings();
        $methodsMap = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $creditsMap = is_array($settings['sale_credits'] ?? null) ? $settings['sale_credits'] : [];

        $dt = $row->fecha ? Carbon::parse($row->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
        $fullDate = $dt->format('d') . ' de ' . Icons::monthName((int) $dt->month) . ' de ' . $dt->year;
        $shortDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month) . ' ' . $dt->year;
        $timeFormatted = $dt->format('h:i') . ($dt->format('A') === 'AM' ? ' a. m.' : ' p. m.');
        $code = 'V-' . str_pad((string) $row->id_venta, 4, '0', STR_PAD_LEFT);
        $total = (float) $row->total;
        $rawMethod = (string) ($methodsMap[(string) $row->id_venta] ?? 'Efectivo');
        $creditInfo = $this->resolveSaleCreditInfo((int) $row->id_venta, $total, $rawMethod, $creditsMap[(string) $row->id_venta] ?? null);

        $itemsSubtotal = array_sum(array_map(fn ($i) => (float) $i['subtotal'], $items));
        $discount = max(0.0, $itemsSubtotal - $total);

        return [
            'raw_id' => (int) $row->id_venta,
            'id' => $code,
            'date' => $shortDate,
            'full_date' => $fullDate,
            'time' => $timeFormatted,
            'iso_date' => $dt->toDateString(),
            'customer' => (string) ($row->cliente_nombre ?: 'Cliente general'),
            'customer_document' => (string) ($row->cliente_cedula ?? ''),
            'customer_phone' => (string) ($row->cliente_telefono ?? ''),
            'seller' => (string) ($row->usuario_nombre ?: 'Milena'),
            'items' => $items,
            'items_count' => array_sum(array_map(fn ($i) => (int) $i['qty'], $items)),
            'subtotal' => $itemsSubtotal > 0 ? $itemsSubtotal : $total,
            'discount' => $discount,
            'total' => $total,
            'raw_method' => $rawMethod,
            'method' => $creditInfo['formatted_method'],
            'is_credit' => $creditInfo['is_credit'],
            'credit_type' => $creditInfo['type'],
            'paid_amount' => $creditInfo['paid'],
            'debt_amount' => $creditInfo['debt'],
            'payment_status' => $creditInfo['status'],
            'abonos' => $creditInfo['abonos'],
        ];
    }

    public function resolveSaleCreditInfo(int $saleId, float $total, string $method, ?array $storedCredit = null): array
    {
        if (is_array($storedCredit) && !empty($storedCredit['type'])) {
            $type = (string) $storedCredit['type'];
            $paid = min($total, max(0.0, (float) ($storedCredit['paid'] ?? 0)));
            $debt = max(0.0, $total - $paid);
            $status = $debt <= 0.01 ? 'Pago' : 'Pendiente';
            $abonos = is_array($storedCredit['abonos'] ?? null) ? $storedCredit['abonos'] : [];
            $formattedMethod = $this->formatCreditMethodLabel($type, $paid, $debt);

            return [
                'is_credit' => true,
                'type' => $type,
                'paid' => $paid,
                'debt' => $debt,
                'status' => $status,
                'abonos' => $abonos,
                'formatted_method' => $formattedMethod,
            ];
        }

        if (stripos($method, 'Credi-contado') !== false) {
            $paid = 0.0;
            $debt = $total;
            if (preg_match('/Contado:\s*\$\s*([\d.]+)/iu', $method, $mPaid)) {
                $paid = (float) str_replace('.', '', $mPaid[1]);
            }
            if (preg_match('/Debe:\s*\$\s*([\d.]+)/iu', $method, $mDebt)) {
                $debt = (float) str_replace('.', '', $mDebt[1]);
            } else {
                $debt = max(0.0, $total - $paid);
            }
            $paid = min($total, max(0.0, $total - $debt));
            $status = $debt <= 0.01 ? 'Pago' : 'Pendiente';

            return [
                'is_credit' => true,
                'type' => 'Credi-contado',
                'paid' => $paid,
                'debt' => $debt,
                'status' => $status,
                'abonos' => [],
                'formatted_method' => $this->formatCreditMethodLabel('Credi-contado', $paid, $debt),
            ];
        }

        if (stripos($method, 'Crédito') !== false || stripos($method, 'Credito') !== false) {
            $debt = $total;
            if (preg_match('/Debe:\s*\$\s*([\d.]+)/iu', $method, $mDebt)) {
                $debt = (float) str_replace('.', '', $mDebt[1]);
            }
            $paid = min($total, max(0.0, $total - $debt));
            $status = $debt <= 0.01 ? 'Pago' : 'Pendiente';

            return [
                'is_credit' => true,
                'type' => 'Crédito',
                'paid' => $paid,
                'debt' => $debt,
                'status' => $status,
                'abonos' => [],
                'formatted_method' => $this->formatCreditMethodLabel('Crédito', $paid, $debt),
            ];
        }

        return [
            'is_credit' => false,
            'type' => '',
            'paid' => $total,
            'debt' => 0.0,
            'status' => 'Pago',
            'abonos' => [],
            'formatted_method' => $method,
        ];
    }

    private function formatCreditMethodLabel(string $type, float $paid, float $debt): string
    {
        if ($type === 'Credi-contado') {
            return 'Credi-contado (Abonado: ' . Icons::money($paid) . ' · Debe: ' . Icons::money($debt) . ')';
        }
        return 'Crédito (Abonado: ' . Icons::money($paid) . ' · Debe: ' . Icons::money($debt) . ')';
    }

    public function registerSale(array $cart, ?int $customerId, int $userId, float $total, string $method): array
    {
        $validUserId = $this->resolveValidUserId($userId);
        if (!$validUserId) {
            throw new \RuntimeException('No existe un usuario válido en la base de datos para registrar la venta.');
        }

        $now = Carbon::now('America/Bogota');
        $nowSql = $now->format('Y-m-d H:i:s');

        $result = DB::transaction(function () use ($cart, $customerId, $validUserId, $total, $nowSql) {
            $saleId = (int) DB::table('ventas')->insertGetId([
                'id_cliente' => $customerId ?: null,
                'id_usuario' => $validUserId,
                'fecha' => $nowSql,
                'total' => $total,
            ]);

            $saleCode = 'V-' . str_pad((string) $saleId, 4, '0', STR_PAD_LEFT);
            $itemsCount = 0;

            foreach ($cart as $item) {
                $prodId = (int) ($item['id'] ?? 0);
                if ($prodId <= 0 && !empty($item['code'])) {
                    $found = DB::table('productos')->where('codigo_barras', $item['code'])->first();
                    $prodId = $found ? (int) $found->id_producto : 0;
                }
                if ($prodId <= 0) {
                    continue;
                }

                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unitPrice = (float) ($item['price'] ?? 0);
                $lineSubtotal = $unitPrice * $qty;
                $itemsCount += $qty;

                DB::table('detalle_venta')->insert([
                    'id_venta' => $saleId,
                    'id_producto' => $prodId,
                    'cantidad' => $qty,
                    'precio_unitario' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ]);

                DB::table('productos')
                    ->where('id_producto', $prodId)
                    ->update([
                        'stock' => DB::raw('GREATEST(0, stock - ' . $qty . ')'),
                    ]);

                DB::table('movimientos_inventario')->insert([
                    'id_producto' => $prodId,
                    'id_usuario' => $validUserId,
                    'tipo_movimiento' => 'Salida',
                    'cantidad' => $qty,
                    'fecha' => $nowSql,
                    'observacion' => 'Venta ' . $saleCode,
                ]);
            }

            return [
                'sale_id' => $saleId,
                'sale_code' => $saleCode,
                'items_count' => $itemsCount,
            ];
        });

        $settings = $this->getSettings();
        $methods = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $credits = is_array($settings['sale_credits'] ?? null) ? $settings['sale_credits'] : [];

        $creditInfo = $this->resolveSaleCreditInfo((int) $result['sale_id'], $total, $method, null);
        if ($creditInfo['is_credit']) {
            $abonos = [];
            if ($creditInfo['paid'] > 0) {
                $abonos[] = [
                    'amount' => $creditInfo['paid'],
                    'date' => $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month) . ' · ' . $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.'),
                    'note' => 'Pago inicial al contado',
                ];
            }
            $credits[(string) $result['sale_id']] = [
                'type' => $creditInfo['type'],
                'total' => $total,
                'paid' => $creditInfo['paid'],
                'debt' => $creditInfo['debt'],
                'status' => $creditInfo['status'],
                'abonos' => $abonos,
            ];
            $method = $creditInfo['formatted_method'];
        }

        $methods[(string) $result['sale_id']] = $method;
        $this->saveSettings([
            'sale_methods' => $methods,
            'sale_credits' => $credits,
        ]);

        $customerName = 'Cliente general';
        if ($customerId) {
            $cust = DB::table('clientes')->where('id_cliente', $customerId)->first();
            if ($cust) {
                $customerName = (string) $cust->nombre;
            }
        }

        return [
            'raw_id' => (int) $result['sale_id'],
            'id' => $result['sale_code'],
            'date' => $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month),
            'time' => $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.'),
            'iso_date' => $now->toDateString(),
            'customer' => $customerName,
            'items_count' => $result['items_count'],
            'method' => $method,
            'total' => $total,
            'is_credit' => $creditInfo['is_credit'],
            'credit_type' => $creditInfo['type'],
            'paid_amount' => $creditInfo['paid'],
            'debt_amount' => $creditInfo['debt'],
            'payment_status' => $creditInfo['status'],
            'today' => true,
        ];
    }

    public function updateSaleAbono(int $saleId, float $amount, string $mode = 'add', string $imageUrl = ''): ?array
    {
        $saleRow = DB::table('ventas')->where('id_venta', $saleId)->first();
        if (!$saleRow) {
            return null;
        }

        $total = (float) $saleRow->total;
        $settings = $this->getSettings();
        $methods = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $credits = is_array($settings['sale_credits'] ?? null) ? $settings['sale_credits'] : [];

        $currentMethod = (string) ($methods[(string) $saleId] ?? 'Efectivo');
        $currentCredit = $this->resolveSaleCreditInfo($saleId, $total, $currentMethod, $credits[(string) $saleId] ?? null);

        $type = $currentCredit['is_credit'] ? $currentCredit['type'] : 'Crédito';
        $previousPaid = (float) $currentCredit['paid'];
        $abonos = is_array($currentCredit['abonos'] ?? null) ? $currentCredit['abonos'] : [];

        $now = Carbon::now('America/Bogota');
        $stamp = $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month) . ' · ' . $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.');

        if ($mode === 'pay_all') {
            $newPaid = $total;
            $added = max(0.0, $total - $previousPaid);
            if ($added > 0) {
                $abonos[] = [
                    'amount' => $added,
                    'date' => $stamp,
                    'note' => 'Pago total de saldo (Paz y salvo)',
                    'image_url' => $imageUrl,
                ];
            }
        } elseif ($mode === 'subtract') {
            $sub = max(0.0, $amount);
            $newPaid = max(0.0, $previousPaid - $sub);
            $effectiveSub = max(0.0, $previousPaid - $newPaid);
            if ($effectiveSub > 0) {
                $abonos[] = [
                    'amount' => -$effectiveSub,
                    'date' => $stamp,
                    'note' => 'Resta / Ajuste de abono',
                    'image_url' => $imageUrl,
                ];
            }
        } elseif ($mode === 'set_total') {
            $newPaid = min($total, max(0.0, $amount));
            $abonos[] = [
                'amount' => $newPaid,
                'date' => $stamp,
                'note' => 'Abono total editado a ' . Icons::money($newPaid),
                'image_url' => $imageUrl,
            ];
        } else {
            $added = max(0.0, $amount);
            $newPaid = min($total, $previousPaid + $added);
            $effectiveAdded = max(0.0, $newPaid - $previousPaid);
            if ($effectiveAdded > 0) {
                $abonos[] = [
                    'amount' => $effectiveAdded,
                    'date' => $stamp,
                    'note' => 'Abono sumado',
                    'image_url' => $imageUrl,
                ];
            }
        }

        $newDebt = max(0.0, $total - $newPaid);
        $newStatus = $newDebt <= 0.01 ? 'Pago' : 'Pendiente';
        $formattedMethod = $this->formatCreditMethodLabel($type, $newPaid, $newDebt);

        $credits[(string) $saleId] = [
            'type' => $type,
            'total' => $total,
            'paid' => $newPaid,
            'debt' => $newDebt,
            'status' => $newStatus,
            'abonos' => $abonos,
        ];
        $methods[(string) $saleId] = $formattedMethod;

        $this->saveSettings([
            'sale_methods' => $methods,
            'sale_credits' => $credits,
        ]);

        return [
            'sale_id' => $saleId,
            'code' => 'V-' . str_pad((string) $saleId, 4, '0', STR_PAD_LEFT),
            'type' => $type,
            'total' => $total,
            'paid' => $newPaid,
            'debt' => $newDebt,
            'status' => $newStatus,
            'method' => $formattedMethod,
        ];
    }

    public function getTopProducts(int $limit = 5, string $dateFrom = '', string $dateTo = ''): array
    {
        $query = DB::table('detalle_venta as dv')
            ->join('productos as p', 'dv.id_producto', '=', 'p.id_producto')
            ->join('ventas as v', 'dv.id_venta', '=', 'v.id_venta');

        if ($dateFrom !== '') {
            $query->whereDate('v.fecha', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('v.fecha', '<=', $dateTo);
        }

        $rows = $query
            ->select(
                'p.id_producto',
                'p.nombre',
                DB::raw('SUM(dv.cantidad) as total_units'),
                DB::raw('SUM(dv.subtotal) as total_revenue')
            )
            ->groupBy('p.id_producto', 'p.nombre')
            ->orderByDesc('total_units')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($r) => [
            'name' => (string) $r->nombre,
            'units' => (int) $r->total_units,
            'total' => (float) $r->total_revenue,
        ])->all();
    }

    public function getProveedoresCatalog(): array
    {
        return DB::table('proveedores')
            ->orderBy('nombre', 'asc')
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id_proveedor,
                'name' => (string) $p->nombre,
                'phone' => (string) ($p->telefono ?? ''),
                'document' => (string) ($p->correo ?? ''),
                'email' => (string) ($p->correo ?? ''),
                'address' => (string) ($p->direccion ?? ''),
            ])->all();
    }

    public function getSupplierInvoices(): array
    {
        $settings = $this->getSettings();
        $metaMap = is_array($settings['supplier_invoices_meta'] ?? null) ? $settings['supplier_invoices_meta'] : [];

        $rows = DB::table('facturas_proveedor as fp')
            ->join('proveedores as p', 'fp.id_proveedor', '=', 'p.id_proveedor')
            ->select(
                'fp.id_factura',
                'fp.id_proveedor',
                'fp.numero_factura',
                'fp.fecha',
                'fp.total',
                'fp.observacion',
                'p.nombre as proveedor_nombre',
                'p.telefono as proveedor_telefono',
                'p.correo as proveedor_correo',
                'p.direccion as proveedor_direccion'
            )
            ->orderBy('fp.fecha', 'desc')
            ->orderBy('fp.id_factura', 'desc')
            ->get();

        return $rows->map(function ($r) use ($metaMap) {
            $obs = (string) ($r->observacion ?? '');
            $meta = is_array($metaMap[(string) $r->id_factura] ?? null) ? $metaMap[(string) $r->id_factura] : [];

            $isPending = stripos($obs, 'Pendiente') !== false;
            $isCredit = stripos($obs, 'Crédito') !== false || stripos($obs, 'Credito') !== false;

            $dueDate = '—';
            if (preg_match('/Vence:\s*([0-9]{4}-[0-9]{2}-[0-9]{2})/i', $obs, $m)) {
                $dueDate = $this->formatShortDate($m[1]);
            } elseif (!empty($meta['due_date'])) {
                $dueDate = $this->formatShortDate((string) $meta['due_date']);
            }

            $dt = $r->fecha ? Carbon::parse($r->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $formattedDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month) . ' ' . $dt->year;

            $document = (string) ($meta['document'] ?? $r->proveedor_correo ?? '');
            $contactParts = array_filter([
                $document !== '' ? ('Doc: ' . $document) : null,
                $r->proveedor_telefono ?: null,
            ]);

            $totalAmount = (float) $r->total;
            $creditAmount = isset($meta['credit_amount']) ? (float) $meta['credit_amount'] : ($isCredit ? $totalAmount : 0.0);
            $cashAmount = isset($meta['cash_amount']) ? (float) $meta['cash_amount'] : ($isCredit ? 0.0 : $totalAmount);

            if (isset($meta['paid_amount']) || isset($meta['debt_amount'])) {
                $paidAmount = min($totalAmount, max(0.0, (float) ($meta['paid_amount'] ?? $cashAmount)));
                $debtAmount = max(0.0, $totalAmount - $paidAmount);
            } else {
                $paidAmount = $isPending ? min($totalAmount, max(0.0, $cashAmount)) : $totalAmount;
                $debtAmount = max(0.0, $totalAmount - $paidAmount);
            }

            $effectiveStatus = $debtAmount <= 0.01 ? 'Pagado' : 'Pendiente';
            $abonos = is_array($meta['abonos'] ?? null) ? $meta['abonos'] : [];

            return [
                'id' => (int) $r->id_factura,
                'supplier_id' => (int) $r->id_proveedor,
                'supplier' => (string) $r->proveedor_nombre,
                'contact' => !empty($contactParts) ? implode(' · ', $contactParts) : 'Proveedor registrado',
                'phone' => (string) ($r->proveedor_telefono ?? ''),
                'document' => $document,
                'email' => $document,
                'address' => (string) ($r->proveedor_direccion ?? ''),
                'invoice' => (string) ($r->numero_factura ?: ('FP-' . $r->id_factura)),
                'date' => $formattedDate,
                'due_date' => $dueDate,
                'type' => $isCredit ? 'Crédito' : 'Contado',
                'status' => $effectiveStatus,
                'amount' => $totalAmount,
                'credit_amount' => $debtAmount,
                'cash_amount' => $paidAmount,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
                'abonos' => $abonos,
                'image_url' => (string) ($meta['image_url'] ?? ''),
                'observation' => $obs,
            ];
        })->all();
    }

    public function saveSupplierInvoice(array $payload): int
    {
        $facturaId = DB::transaction(function () use ($payload) {
            $supplierName = trim((string) ($payload['supplier'] ?? ''));
            $phone = trim((string) ($payload['phone'] ?? ''));
            $document = trim((string) ($payload['document'] ?? $payload['email'] ?? ''));
            $address = trim((string) ($payload['address'] ?? ''));

            $existing = DB::table('proveedores')
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($supplierName)])
                ->first();

            if ($existing) {
                $provId = (int) $existing->id_proveedor;
                $updates = [];
                if ($phone !== '') {
                    $updates['telefono'] = $phone;
                }
                if ($document !== '') {
                    $updates['correo'] = $document;
                }
                if ($address !== '') {
                    $updates['direccion'] = $address;
                }
                if (!empty($updates)) {
                    DB::table('proveedores')->where('id_proveedor', $provId)->update($updates);
                }
            } else {
                $provId = (int) DB::table('proveedores')->insertGetId([
                    'nombre' => $supplierName,
                    'telefono' => $phone !== '' ? $phone : null,
                    'correo' => $document !== '' ? $document : null,
                    'direccion' => $address !== '' ? $address : null,
                ]);
            }

            $creditAmount = max(0.0, (float) ($payload['credit_amount'] ?? 0));
            $cashAmount = max(0.0, (float) ($payload['cash_amount'] ?? 0));
            $totalAmount = (float) ($payload['amount'] ?? 0);
            if ($totalAmount <= 0) {
                $totalAmount = $creditAmount + $cashAmount;
            }

            $type = ($creditAmount > 0 || ($payload['type'] ?? '') === 'Crédito' && $cashAmount <= 0) ? 'Crédito' : 'Contado';
            $status = $creditAmount > 0 || $type === 'Crédito' ? 'Pendiente' : 'Pagado';

            $obsParts = [$type, $status];
            if ($document !== '') {
                $obsParts[] = 'Doc: ' . $document;
            }
            if ($type === 'Crédito' && !empty($payload['due_date'])) {
                $obsParts[] = 'Vence: ' . $payload['due_date'];
            }
            if (!empty($payload['observation'])) {
                $obsParts[] = trim((string) $payload['observation']);
            }

            $dateSql = !empty($payload['date'])
                ? Carbon::parse($payload['date'], 'America/Bogota')->format('Y-m-d H:i:s')
                : Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

            return (int) DB::table('facturas_proveedor')->insertGetId([
                'id_proveedor' => $provId,
                'numero_factura' => $payload['invoice'] !== '' ? $payload['invoice'] : null,
                'fecha' => $dateSql,
                'total' => $totalAmount,
                'observacion' => mb_substr(implode(' | ', $obsParts), 0, 255),
            ]);
        });

        $settings = $this->getSettings();
        $metaMap = is_array($settings['supplier_invoices_meta'] ?? null) ? $settings['supplier_invoices_meta'] : [];
        $initCredit = max(0.0, (float) ($payload['credit_amount'] ?? 0));
        $initCash = max(0.0, (float) ($payload['cash_amount'] ?? 0));
        $abonos = [];
        if ($initCash > 0) {
            $now = Carbon::now('America/Bogota');
            $abonos[] = [
                'amount' => $initCash,
                'date' => $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month) . ' · ' . $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.'),
                'note' => 'Pago inicial de contado',
                'image_url' => trim((string) ($payload['image_url'] ?? '')),
            ];
        }
        $metaMap[(string) $facturaId] = [
            'document' => trim((string) ($payload['document'] ?? '')),
            'credit_amount' => $initCredit,
            'cash_amount' => $initCash,
            'paid_amount' => $initCash,
            'debt_amount' => $initCredit,
            'abonos' => $abonos,
            'due_date' => trim((string) ($payload['due_date'] ?? '')),
            'image_url' => trim((string) ($payload['image_url'] ?? '')),
        ];
        $this->saveSettings(['supplier_invoices_meta' => $metaMap]);

        return $facturaId;
    }

    public function updateSupplierAbono(int $facturaId, float $amount, string $mode = 'add', string $imageUrl = ''): ?array
    {
        $row = DB::table('facturas_proveedor')->where('id_factura', $facturaId)->first();
        if (!$row) {
            return null;
        }

        $total = (float) $row->total;
        $obs = (string) ($row->observacion ?? '');
        $isPending = stripos($obs, 'Pendiente') !== false;

        $settings = $this->getSettings();
        $metaMap = is_array($settings['supplier_invoices_meta'] ?? null) ? $settings['supplier_invoices_meta'] : [];
        $meta = is_array($metaMap[(string) $facturaId] ?? null) ? $metaMap[(string) $facturaId] : [];

        $previousPaid = isset($meta['paid_amount'])
            ? (float) $meta['paid_amount']
            : (isset($meta['cash_amount']) ? (float) $meta['cash_amount'] : ($isPending ? 0.0 : $total));
        $previousPaid = min($total, max(0.0, $previousPaid));
        $abonos = is_array($meta['abonos'] ?? null) ? $meta['abonos'] : [];

        $now = Carbon::now('America/Bogota');
        $stamp = $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month) . ' · ' . $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.');

        if ($mode === 'pay_all') {
            $newPaid = $total;
            $added = max(0.0, $total - $previousPaid);
            if ($added > 0) {
                $abonos[] = [
                    'amount' => $added,
                    'date' => $stamp,
                    'note' => 'Pago total de saldo (Paz y salvo)',
                    'image_url' => $imageUrl,
                ];
            }
        } elseif ($mode === 'subtract') {
            $sub = max(0.0, $amount);
            $newPaid = max(0.0, $previousPaid - $sub);
            $effectiveSub = max(0.0, $previousPaid - $newPaid);
            if ($effectiveSub > 0) {
                $abonos[] = [
                    'amount' => -$effectiveSub,
                    'date' => $stamp,
                    'note' => 'Resta / Ajuste de abono',
                    'image_url' => $imageUrl,
                ];
            }
        } elseif ($mode === 'set_total') {
            $newPaid = min($total, max(0.0, $amount));
            $abonos[] = [
                'amount' => $newPaid,
                'date' => $stamp,
                'note' => 'Total abonado editado a ' . Icons::money($newPaid),
                'image_url' => $imageUrl,
            ];
        } else {
            $added = max(0.0, $amount);
            $newPaid = min($total, $previousPaid + $added);
            $effectiveAdded = max(0.0, $newPaid - $previousPaid);
            if ($effectiveAdded > 0) {
                $abonos[] = [
                    'amount' => $effectiveAdded,
                    'date' => $stamp,
                    'note' => 'Abono sumado',
                    'image_url' => $imageUrl,
                ];
            }
        }

        $newDebt = max(0.0, $total - $newPaid);
        $newStatus = $newDebt <= 0.01 ? 'Pagado' : 'Pendiente';

        if ($newStatus === 'Pagado') {
            $newObs = stripos($obs, 'Pendiente') !== false
                ? str_ireplace('Pendiente', 'Pagado', $obs)
                : (stripos($obs, 'Pagado') !== false ? $obs : trim($obs . ' | Pagado', ' |'));
        } else {
            $newObs = stripos($obs, 'Pagado') !== false
                ? str_ireplace('Pagado', 'Pendiente', $obs)
                : (stripos($obs, 'Pendiente') !== false ? $obs : trim($obs . ' | Pendiente', ' |'));
        }

        DB::table('facturas_proveedor')
            ->where('id_factura', $facturaId)
            ->update(['observacion' => mb_substr($newObs, 0, 255)]);

        $meta['paid_amount'] = $newPaid;
        $meta['debt_amount'] = $newDebt;
        $meta['cash_amount'] = $newPaid;
        $meta['credit_amount'] = $newDebt;
        $meta['abonos'] = $abonos;
        if ($imageUrl !== '' && empty($meta['image_url'])) {
            $meta['image_url'] = $imageUrl;
        }
        $metaMap[(string) $facturaId] = $meta;
        $this->saveSettings(['supplier_invoices_meta' => $metaMap]);

        return [
            'id' => $facturaId,
            'invoice' => (string) ($row->numero_factura ?: ('FP-' . $row->id_factura)),
            'total' => $total,
            'paid' => $newPaid,
            'debt' => $newDebt,
            'status' => $newStatus,
        ];
    }

    public function markSupplierInvoicePaid(int $facturaId): string
    {
        $row = DB::table('facturas_proveedor')->where('id_factura', $facturaId)->first();
        if (!$row) {
            return '';
        }

        $obs = (string) ($row->observacion ?? '');
        if (stripos($obs, 'Pendiente') !== false) {
            $newObs = str_ireplace('Pendiente', 'Pagado', $obs);
        } else {
            $newObs = trim($obs . ' | Pagado', ' |');
        }

        DB::table('facturas_proveedor')
            ->where('id_factura', $facturaId)
            ->update(['observacion' => mb_substr($newObs, 0, 255)]);

        return (string) ($row->numero_factura ?: ('FP-' . $row->id_factura));
    }

    public function getExpenses(): array
    {
        $todayIso = Carbon::now('America/Bogota')->toDateString();

        $rows = DB::table('gastos_operativos as g')
            ->leftJoin('usuarios as u', 'g.id_usuario', '=', 'u.id_usuario')
            ->select('g.*', 'u.nombre as usuario_nombre')
            ->orderBy('g.fecha', 'desc')
            ->orderBy('g.id_gasto', 'desc')
            ->get();

        return $rows->map(function ($g) use ($todayIso) {
            $dt = $g->fecha ? Carbon::parse($g->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $formattedDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month) . ' ' . $dt->year;

            return [
                'id' => (int) $g->id_gasto,
                'date' => $formattedDate,
                'iso_date' => $dt->toDateString(),
                'month' => (int) $dt->month,
                'year' => (int) $dt->year,
                'concept' => (string) $g->concepto,
                'description' => (string) ($g->descripcion ?? ''),
                'user_name' => (string) ($g->usuario_nombre ?? 'Sistema'),
                'total' => (float) $g->monto,
                'today' => $dt->toDateString() === $todayIso,
            ];
        })->all();
    }

    public function saveExpense(array $payload, int $userId): int
    {
        $validUserId = $this->resolveValidUserId($userId);
        if (!$validUserId) {
            throw new \RuntimeException('No existe un usuario válido en la base de datos.');
        }

        $dateSql = !empty($payload['date'])
            ? Carbon::parse($payload['date'], 'America/Bogota')->format('Y-m-d H:i:s')
            : Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

        return (int) DB::table('gastos_operativos')->insertGetId([
            'id_usuario' => $validUserId,
            'concepto' => $payload['concept'],
            'descripcion' => $payload['description'] !== '' ? mb_substr($payload['description'], 0, 255) : null,
            'monto' => (float) ($payload['total'] ?? 0),
            'fecha' => $dateSql,
        ]);
    }

    private function resolveValidUserId(int $userId): ?int
    {
        if ($userId > 0 && DB::table('usuarios')->where('id_usuario', $userId)->exists()) {
            return $userId;
        }

        $first = DB::table('usuarios')->orderBy('id_usuario', 'asc')->value('id_usuario');
        return $first ? (int) $first : null;
    }

    private function formatShortDate(string $iso): string
    {
        $ts = strtotime($iso);
        if (!$ts) {
            return $iso;
        }
        $d = date('d', $ts);
        $m = Icons::shortMonthName((int) date('n', $ts));
        $y = date('Y', $ts);
        return "{$d} {$m} {$y}";
    }
}
